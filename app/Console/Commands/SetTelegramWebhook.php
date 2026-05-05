<?php

namespace App\Console\Commands;

use App\Services\TelegramService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bot:webhook {url? : Webhook URL (default: APP_URL/webhook/telegram)}')]
#[Description('Telegram bot webhook-unu qeydiyyatdan keçirir')]
class SetTelegramWebhook extends Command
{
    public function handle(TelegramService $telegram): int
    {
        $url = $this->argument('url')
            ?? config('app.url') . '/webhook/telegram';

        $this->info("Webhook qurulur: {$url}");

        if ($telegram->setWebhook($url)) {
            $this->info('Webhook uğurla quruldu!');
            return Command::SUCCESS;
        }

        $this->error('Webhook qurmaq alınmadı. TELEGRAM_BOT_TOKEN-i yoxlayın.');
        return Command::FAILURE;
    }
}
