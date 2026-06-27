<?php

namespace App\Jobs;

use App\Services\JobScraperService;
use App\Services\Scrapers\ScraperInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Scrape a SINGLE source through the full pipeline, asynchronously.
 *
 * One job per source gives true failure isolation: a source that throws is
 * retried independently and never blocks the others. Driver-agnostic — runs on
 * the current `database` queue and on Redis with no code change.
 */
class ScrapeSourceJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /** Max attempts before the job is marked failed. */
    public int $tries;

    /** Max seconds a single attempt may run. */
    public int $timeout;

    /** Seconds to wait between retries. @var array<int, int> */
    public array $backoff;

    /**
     * @param  class-string<ScraperInterface>  $scraperClass
     */
    public function __construct(
        public string $scraperClass,
        public ?string $scope = null,
    ) {
        $this->tries   = (int) config('scrapers.queue.tries', 3);
        $this->timeout = (int) config('scrapers.queue.timeout', 300);
        $this->backoff = (array) config('scrapers.queue.backoff', [60, 300, 900]);

        $this->onConnection(config('scrapers.queue.connection'));
        $this->onQueue(config('scrapers.queue.queue', 'scrapers'));
    }

    public function handle(JobScraperService $orchestrator): void
    {
        /** @var ScraperInterface $scraper */
        $scraper = app($this->scraperClass);

        $orchestrator->scrapeSource($scraper, $this->scope);
    }

    /** Final failure after all retries are exhausted — logged, not fatal. */
    public function failed(Throwable $e): void
    {
        Log::error('scrape.source.failed', [
            'scraper' => $this->scraperClass,
            'scope'   => $this->scope,
            'error'   => $e->getMessage(),
        ]);
    }
}
