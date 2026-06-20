<?php

namespace App\Services;

use App\Models\Vacancy;
use App\Services\Scrapers\BossAzScraper;
use App\Services\Scrapers\DjinniScraper;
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
        // IsBazarScraper::class,   // isbazar.az domeni artıq mövcud deyil (DNS həll olunmur), skip
        LinkedInScraper::class,
        DjinniScraper::class,
    ];

    private JobRelevanceFilter $filter;

    public function __construct(?JobRelevanceFilter $filter = null)
    {
        $this->filter = $filter ?? new JobRelevanceFilter();
    }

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

                    // 1) Yalnız PHP/Laravel fokuslu elanlar (Symfony-only / Magento / Moodle / CakePHP / qeyri-PHP xaric).
                    if (!$this->filter->isRelevant($job['title'], $job['description'] ?? '')) {
                        continue;
                    }

                    $class = $this->filter->classify($job);

                    // 2) Yalnız tam REMOTE — on-site və hybrid elanlar saxlanılmır.
                    if ($class['workplace_type'] === 'onsite' || $class['workplace_type'] === 'hybrid') {
                        continue;
                    }

                    // 3) Azərbaycana açıq deyilsə VƏ qeyri-müəyyən deyilsə (açıq tək-ölkə məhdudiyyəti) → atılır.
                    //    Yalnız AZ-yə uyğun (valid) və ya qeyri-müəyyən (needs_review) elanlar saxlanılır.
                    if (!$class['is_available_for_azerbaijan'] && !$class['needs_review']) {
                        continue;
                    }

                    $exists = Vacancy::where('url', $job['url'])->exists();

                    if (!$exists) {
                        Vacancy::create($job + $class);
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
