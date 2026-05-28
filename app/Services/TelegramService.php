<?php

namespace App\Services;

use App\Models\Subscriber;
use App\Models\Vacancy;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    private Client $client;
    private string $token;
    private string $apiBase;

    public function __construct()
    {
        $this->token = config('telegram.bot_token');
        $this->apiBase = "https://api.telegram.org/bot{$this->token}";
        $this->client = new Client(['timeout' => 30]);
    }

    public function sendMessage(int|string $chatId, string $text, array $extra = []): bool
    {
        try {
            $this->client->post("{$this->apiBase}/sendMessage", [
                'json' => array_merge([
                    'chat_id'                  => $chatId,
                    'text'                     => $text,
                    'parse_mode'               => 'HTML',
                    'disable_web_page_preview' => true,
                ], $extra),
            ]);

            return true;
        } catch (RequestException $e) {
            Log::error("Telegram sendMessage error to {$chatId}: " . $e->getMessage());
            return false;
        }
    }

    public function broadcastVacancy(Vacancy $vacancy): int
    {
        $message = $this->formatVacancy($vacancy);
        $subscribers = Subscriber::active()->get();
        $sent = 0;

        foreach ($subscribers as $subscriber) {
            if ($this->sendMessage($subscriber->chat_id, $message)) {
                $sent++;
                usleep(50000); // 50ms delay between messages to avoid rate limits
            }
        }

        // Also send to channel if configured
        $channelId = config('telegram.channel_id');
        if ($channelId) {
            $this->sendMessage($channelId, $message);
        }

        return $sent;
    }

    public function formatVacancy(Vacancy $vacancy): string
    {
        $lines = [];
        $lines[] = "💼 <b>" . htmlspecialchars($vacancy->title) . "</b>";

        if ($vacancy->company) {
            $lines[] = "🏢 " . htmlspecialchars($vacancy->company);
        }

        if ($vacancy->location) {
            $lines[] = "📍 " . htmlspecialchars($vacancy->location);
        }

        if ($vacancy->salary) {
            $lines[] = "💰 " . htmlspecialchars($vacancy->salary);
        }

        if ($vacancy->description) {
            $desc = strip_tags($vacancy->description);
            $desc = mb_substr($desc, 0, 300);
            if (mb_strlen($vacancy->description) > 300) {
                $desc .= '...';
            }
            $lines[] = "\n📝 " . htmlspecialchars($desc);
        }

        $lines[] = "\n🔗 <a href=\"{$vacancy->url}\">" . htmlspecialchars($vacancy->source) . " - Müraciət et</a>";
        $lines[] = "\n#php #laravel #azerbaijan #vakansiya";

        return implode("\n", $lines);
    }

    public function setWebhook(string $webhookUrl): bool
    {
        try {
            $response = $this->client->post("{$this->apiBase}/setWebhook", [
                'json' => ['url' => $webhookUrl],
            ]);

            $body = json_decode((string) $response->getBody(), true);
            return $body['ok'] ?? false;
        } catch (RequestException $e) {
            Log::error("setWebhook error: " . $e->getMessage());
            return false;
        }
    }

    public function deleteWebhook(): bool
    {
        try {
            $this->client->post("{$this->apiBase}/deleteWebhook");
            return true;
        } catch (RequestException $e) {
            Log::error("deleteWebhook error: " . $e->getMessage());
            return false;
        }
    }

    public function answerUpdate(array $update): void
    {
        $message = $update['message'] ?? null;

        if (!$message) {
            return;
        }

        $chatId = $message['chat']['id'];
        $text = $message['text'] ?? '';
        $username = $message['from']['username'] ?? null;
        $firstName = $message['from']['first_name'] ?? null;

        match (true) {
            str_starts_with($text, '/start')    => $this->handleStart($chatId, $username, $firstName),
            str_starts_with($text, '/stop')     => $this->handleStop($chatId),
            str_starts_with($text, '/help')     => $this->handleHelp($chatId),
            str_starts_with($text, '/latest')   => $this->handleLatest($chatId),
            str_starts_with($text, '/email')    => $this->handleEmail($chatId, $text),
            str_starts_with($text, '/whatsapp') => $this->handleWhatsApp($chatId, $text),
            default => $this->sendMessage($chatId, "Bilinməyən əmr. /help - kömək üçün."),
        };
    }

    private function handleStart(int $chatId, ?string $username, ?string $firstName): void
    {
        Subscriber::updateOrCreate(
            ['chat_id' => $chatId],
            ['username' => $username, 'first_name' => $firstName, 'active' => true]
        );

        $name = $firstName ?? $username ?? 'Dostum';
        $this->sendMessage($chatId,
            "Salam, <b>{$name}</b>! 👋\n\n" .
            "Mən Azərbaycandakı PHP/Laravel vakansiyalarını izləyirəm.\n\n" .
            "Yeni vakansiya tapılan kimi sizi xəbərdar edəcəyəm! 🚀\n\n" .
            "/latest - Son vakansiyalara bax\n" .
            "/stop - Abunəliyi ləğv et\n" .
            "/help - Kömək"
        );
    }

    private function handleStop(int $chatId): void
    {
        Subscriber::where('chat_id', $chatId)->update(['active' => false]);
        $this->sendMessage($chatId, "Abunəlik ləğv edildi. Geri qayıtmaq üçün /start yazın.");
    }

    private function handleHelp(int $chatId): void
    {
        $this->sendMessage($chatId,
            "📋 <b>Əmrlər:</b>\n\n" .
            "/start - Abunə ol, vakansiyalar al\n" .
            "/stop - Abunəliyi ləğv et\n" .
            "/latest - Son 5 vakansiyaya bax\n" .
            "/email user@example.com - Email bildirişlərini aktiv et\n" .
            "/whatsapp +994501234567 - WhatsApp bildirişlərini aktiv et\n" .
            "/help - Bu menyu\n\n" .
            "Bot hər 2 saatda bir jobsearch.az, hellojob.az, LinkedIn-dən " .
            "PHP/Laravel vakansiyalarını yoxlayır."
        );
    }

    private function handleEmail(int $chatId, string $text): void
    {
        $parts = explode(' ', trim($text), 2);
        $email = trim($parts[1] ?? '');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->sendMessage($chatId, "❌ Düzgün email daxil edin.\nNümunə: <code>/email siz@gmail.com</code>");
            return;
        }

        Subscriber::where('chat_id', $chatId)->update(['email' => $email]);
        $this->sendMessage($chatId, "✅ Email qeydə alındı: <b>{$email}</b>\nArtıq vakansiyalar emailinizə də göndəriləcək.");
    }

    private function handleWhatsApp(int $chatId, string $text): void
    {
        $parts = explode(' ', trim($text), 2);
        $number = trim($parts[1] ?? '');
        $number = preg_replace('/[^\d+]/', '', $number);

        if (!$number || !preg_match('/^\+?994\d{9}$/', $number)) {
            $this->sendMessage($chatId, "❌ Düzgün Azərbaycan nömrəsi daxil edin.\nNümunə: <code>/whatsapp +994501234567</code>");
            return;
        }

        Subscriber::where('chat_id', $chatId)->update(['whatsapp_number' => $number]);
        $this->sendMessage($chatId, "✅ WhatsApp nömrəsi qeydə alındı: <b>{$number}</b>\nArtıq vakansiyalar WhatsApp-a da göndəriləcək.");
    }

    private function handleLatest(int $chatId): void
    {
        $vacancies = Vacancy::latest()->take(5)->get();

        if ($vacancies->isEmpty()) {
            $this->sendMessage($chatId, "Hələ heç bir vakansiya tapılmayıb. Bir az gözləyin.");
            return;
        }

        foreach ($vacancies as $vacancy) {
            $this->sendMessage($chatId, $this->formatVacancy($vacancy));
            usleep(200000);
        }
    }
}
