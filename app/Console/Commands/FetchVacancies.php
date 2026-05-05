<?php

namespace App\Console\Commands;

use App\Services\JobScraperService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bot:fetch')]
#[Description('Azərbaycan saytlarından PHP/Laravel vakansiyaları çəkir')]
class FetchVacancies extends Command
{
    public function handle(JobScraperService $scraper): int
    {
        $this->info('Vakansiyalar yoxlanılır...');

        $newCount = $scraper->scrapeAndSave();

        $this->info("Tamamlandı. {$newCount} yeni vakansiya tapıldı.");

        return Command::SUCCESS;
    }
}
