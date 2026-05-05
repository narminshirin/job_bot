<?php

namespace App\Console\Commands;

use App\Models\Vacancy;
use App\Services\TelegramService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bot:send')]
#[Description('Göndərilməmiş vakansiyaları Telegram abunəçilərinə göndərir')]
class SendVacancies extends Command
{
    public function handle(TelegramService $telegram): int
    {
        $vacancies = Vacancy::unsent()->latest()->get();

        if ($vacancies->isEmpty()) {
            $this->info('Göndəriləcək yeni vakansiya yoxdur.');
            return Command::SUCCESS;
        }

        $this->info("{$vacancies->count()} vakansiya göndəriləcək...");

        foreach ($vacancies as $vacancy) {
            $sent = $telegram->broadcastVacancy($vacancy);
            $vacancy->update(['sent' => true]);
            $this->line("  ✓ [{$vacancy->source}] {$vacancy->title} → {$sent} abunəçiyə göndərildi");
            sleep(1);
        }

        $this->info('Bütün vakansiyalar göndərildi.');
        return Command::SUCCESS;
    }
}
