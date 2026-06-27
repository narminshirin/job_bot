<?php

namespace App\Console\Commands;

use App\Mail\VacancyNotification;
use App\Models\Subscriber;
use App\Models\Vacancy;
use App\Services\TelegramService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Kstmostofa\LaravelWhatsApp\Facades\WhatsApp;

#[Signature('bot:send')]
#[Description('Göndərilməmiş vakansiyaları bütün kanallara (Telegram, Email, WhatsApp) göndərir')]
class SendVacancies extends Command
{
    public function handle(TelegramService $telegram): int
    {
        // Onsite/hybrid elanlar broadcast olunmur (remote-first qaydası).
        $vacancies = Vacancy::remoteFirst()->unsent()->latest()->get();

        if ($vacancies->isEmpty()) {
            $this->info('Göndəriləcək yeni vakansiya yoxdur.');
            return Command::SUCCESS;
        }

        $this->info("{$vacancies->count()} vakansiya göndəriləcək...");

        foreach ($vacancies as $vacancy) {
            $sent = $telegram->broadcastVacancy($vacancy);
            $vacancy->update(['sent' => true]);
            $this->line("  ✓ Telegram [{$vacancy->source}] {$vacancy->title} → {$sent} abunəçi");
            sleep(1);
        }

        $this->sendEmails($vacancies->all());
        $this->sendWhatsApp($vacancies->all());

        $this->info('Bütün vakansiyalar göndərildi.');
        return Command::SUCCESS;
    }

    private function sendEmails(array $vacancies): void
    {
        $subscribers = Subscriber::active()->whereNotNull('email')->get();

        if ($subscribers->isEmpty()) {
            return;
        }

        $this->info("Email göndərilir ({$subscribers->count()} abunəçi)...");

        foreach ($subscribers as $subscriber) {
            try {
                Mail::to($subscriber->email)->send(new VacancyNotification($vacancies));
                $this->line("  ✓ Email → {$subscriber->email}");
            } catch (\Exception $e) {
                Log::error("Email göndərmə xətası [{$subscriber->email}]: " . $e->getMessage());
                $this->warn("  ✗ Email xəta: {$subscriber->email}");
            }
            usleep(200000);
        }
    }

    private function sendWhatsApp(array $vacancies): void
    {
        if (!config('laravel-whatsapp.web.enabled')) {
            return;
        }

        $subscribers = Subscriber::active()->whereNotNull('whatsapp_number')->get();

        if ($subscribers->isEmpty()) {
            return;
        }

        $this->info("WhatsApp göndərilir ({$subscribers->count()} abunəçi)...");

        $lines = ["🚀 *HirePath — Yeni Vakansiyalar*\n"];
        foreach ($vacancies as $vacancy) {
            $lines[] = "💼 *{$vacancy->title}*";
            if ($vacancy->company) $lines[] = "🏢 {$vacancy->company}";
            if ($vacancy->location) $lines[] = "📍 {$vacancy->location}";
            $lines[] = "🔗 {$vacancy->url}";
            $lines[] = "---";
        }
        $message = implode("\n", $lines);

        foreach ($subscribers as $subscriber) {
            try {
                $number = ltrim($subscriber->whatsapp_number, '+') . '@c.us';
                WhatsApp::web('main')->messages()->sendText($number, $message);
                $this->line("  ✓ WhatsApp → {$subscriber->whatsapp_number}");
            } catch (\Exception $e) {
                Log::error("WhatsApp göndərmə xətası [{$subscriber->whatsapp_number}]: " . $e->getMessage());
                $this->warn("  ✗ WhatsApp xəta: {$subscriber->whatsapp_number}");
            }
            usleep(500000);
        }
    }
}
