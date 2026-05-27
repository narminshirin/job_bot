<?php

namespace App\Services;

use App\Models\Vacancy;
use App\Services\Scrapers\BossAzScraper;
use App\Services\Scrapers\HelloJobScraper;
use App\Services\Scrapers\IsBazarScraper;
use App\Services\Scrapers\JobsearchAzScraper;
use App\Services\Scrapers\LinkedInScraper;
use Illuminate\Support\Facades\Log;

class JobScraperService
{
    private array $scrapers = [
        // BossAzScraper::class,    // Next.js client-side render + anti-bot, skip
        JobsearchAzScraper::class,
        HelloJobScraper::class,
        IsBazarScraper::class,
        LinkedInScraper::class,
    ];

    public function scrapeAndSave(): int
    {
        $newCount = 0;

        foreach ($this->scrapers as $scraperClass) {
            try {
                $scraper = new $scraperClass();
                $jobs = $scraper->fetch();

                foreach ($jobs as $job) {
                    if (empty($job['url']) || empty($job['title'])) {
                        continue;
                    }

                    $exists = Vacancy::where('url', $job['url'])->exists();

                    if (!$exists) {
                        Vacancy::create($job);
                        $newCount++;
                    }
                }

                Log::info("{$scraperClass}: " . count($jobs) . " vakansiya tapıldı.");
            } catch (\Exception $e) {
                Log::error("Scraper error [{$scraperClass}]: " . $e->getMessage());
            }
        }

        return $newCount;
    }
}
