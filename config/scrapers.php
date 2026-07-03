<?php

use App\Services\Scrapers\BossAzScraper;
use App\Services\Scrapers\DjinniScraper;
use App\Services\Scrapers\HelloJobScraper;
use App\Services\Scrapers\IsBazarScraper;
use App\Services\Scrapers\JobsearchAzScraper;
use App\Services\Scrapers\LeverScraper;
use App\Services\Scrapers\LinkedInScraper;
use App\Services\Scrapers\RecruiteeScraper;
use App\Services\Scrapers\RemotiveScraper;
use App\Services\Scrapers\WorkableScraper;

return [

    /*
    |--------------------------------------------------------------------------
    | Default policy scope
    |--------------------------------------------------------------------------
    |
    | The scope the orchestrator uses when none is passed explicitly. Filtering
    | happens ONLY in App\Services\JobPolicyEngine. Supported scopes:
    |
    |   az                 → AZ-related remote jobs (onsite/hybrid excluded)
    |   az_market          → AZ-related PHP/Java jobs (onsite kept — local market)
    |   global_remote_only → remote jobs only (onsite/hybrid rejected)
    |   all                → no filtering at all
    |   az_remote_blend    → AZ-eligible remote jobs + remote jobs needing review
    |                        (onsite/hybrid excluded product-wide)
    |
    */
    'default_scope' => env('SCRAPE_DEFAULT_SCOPE', 'az_remote_blend'),

    /*
    |--------------------------------------------------------------------------
    | Per-source policy map
    |--------------------------------------------------------------------------
    |
    | Each source can run under its own PolicyEngine scope in a single fetch.
    | Used when `bot:fetch` is run WITHOUT an explicit --scope. Keyed by the
    | scraper's name() (its source domain); '*' is the fallback.
    |
    */
    'policies' => [
        'djinni.co'    => 'djinni_rich',          // 100% remote, worldwide/AZ, no gambling/WP/UA-native/EU-only, $1500+, today/yesterday
        'linkedin.com' => 'global_remote_only',    // remote only (drops onsite/hybrid) + today/yesterday recency
        'remotive.com' => 'az_remote_blend',       // pulsuz public API; remote + AZ-eligible/review (recency tələbi yoxdur)
        'lever'        => 'az_remote_blend',        // şirkət ATS-ləri (ats.* slug-ları), per-row source = şirkət domeni
        'workable'     => 'az_remote_blend',
        'recruitee'    => 'az_remote_blend',
        // AZ yerli lövhələr → AZ bazarı bölməsini qidalandırır (AZ-related PHP/Java, onsite daxil).
        'jobsearch.az' => 'az_market',
        'hellojob.az'  => 'az_market',
        'boss.az'      => 'az_market',
        'isbazar.az'   => 'az_market',
        '*'            => 'az_remote_blend',
    ],

    /*
    |--------------------------------------------------------------------------
    | ATS company boards (Lever / Workable / Recruitee)
    |--------------------------------------------------------------------------
    |
    | Standart recruiting platformalarının pulsuz public JSON API-larından oxunan
    | fərdi şirkət karyera lövhələri. Yeni şirkət əlavə etmək = uyğun platformaya
    | bir sətir: 'ats-slug' => ['name' => 'Görünən ad', 'source' => 'domen'].
    | Müvafiq scraper (Lever/Workable/Recruitee) bütün slug-ları avtomatik gəzir.
    |
    */
    'ats' => [
        'lever' => [
            'kinsta' => ['name' => 'Kinsta', 'source' => 'kinsta.com'],
        ],
        'workable' => [
            'netguru' => ['name' => 'Netguru', 'source' => 'netguru.com'],
        ],
        'recruitee' => [
            'madewithlove' => ['name' => 'madewithlove', 'source' => 'madewithlove.com'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue configuration (driver-agnostic)
    |--------------------------------------------------------------------------
    |
    | Async scraping runs through App\Jobs\ScrapeSourceJob. It works on the
    | current `database` queue driver and on Redis without code changes — set
    | SCRAPE_QUEUE_CONNECTION=redis once Redis is provisioned.
    |
    */
    'queue' => [
        'connection' => env('SCRAPE_QUEUE_CONNECTION'), // null = default connection
        'queue'      => env('SCRAPE_QUEUE', 'scrapers'),
        'tries'      => (int) env('SCRAPE_TRIES', 3),
        'backoff'    => [60, 300, 900], // seconds between retries
        'timeout'    => (int) env('SCRAPE_TIMEOUT', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP / anti-bot behaviour (applied by BaseScraper)
    |--------------------------------------------------------------------------
    */
    'http' => [
        'timeout'             => (int) env('SCRAPE_HTTP_TIMEOUT', 30),
        'retries'             => (int) env('SCRAPE_HTTP_RETRIES', 3),
        'retry_base_delay_ms' => (int) env('SCRAPE_HTTP_RETRY_DELAY', 500),
        // Minimum seconds between two requests to the SAME domain (per-domain
        // rate limiting via the cache store). 0 disables throttling.
        'rate_limit_seconds'  => (float) env('SCRAPE_RATE_LIMIT', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Registered sources (Open/Closed: add a class here, change nothing else)
    |--------------------------------------------------------------------------
    |
    | Each class must implement App\Services\Scrapers\ScraperInterface.
    |
    */
    'sources' => [
        JobsearchAzScraper::class,
        HelloJobScraper::class,
        LinkedInScraper::class,
        DjinniScraper::class,
        RemotiveScraper::class,
        LeverScraper::class,
        WorkableScraper::class,
        RecruiteeScraper::class,
        BossAzScraper::class,    // boss.az: Next.js client-side render + anti-bot — nəticə qeyri-sabit ola bilər
        IsBazarScraper::class,   // isbazar.az: domen hazırda DNS-də həll olunmur — uğursuz olarsa per-source izolə edilir
    ],

];
