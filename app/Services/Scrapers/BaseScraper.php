<?php

namespace App\Services\Scrapers;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * SCRAPER LAYER base class — HTTP plumbing only.
 *
 * Provides resilient fetching (retry + exponential backoff, user-agent
 * rotation, per-domain rate limiting) shared by all scrapers. It contains NO
 * filtering, classification or business logic — subclasses extract raw rows and
 * the downstream pipeline decides everything else.
 */
abstract class BaseScraper implements ScraperInterface
{
    protected Client $client;

    /** Rotated per request to reduce trivial bot fingerprinting. */
    private const USER_AGENTS = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15',
        'Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:120.0) Gecko/20100101 Firefox/120.0',
    ];

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => (int) config('scrapers.http.timeout', 30),
            'verify'  => false,
            'headers' => [
                'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'az,en-US;q=0.7,en;q=0.3',
            ],
        ]);
    }

    /**
     * Source identifier for logging/persistence. Defaults to the class short
     * name; scrapers override this with their source domain.
     */
    public function name(): string
    {
        return class_basename(static::class);
    }

    /**
     * GET a URL with per-domain throttling, UA rotation and retry/backoff.
     * Returns the body, or null after all retries fail (so a single bad URL
     * never aborts a scrape run).
     */
    protected function get(string $url): ?string
    {
        $retries = max(1, (int) config('scrapers.http.retries', 3));
        $baseMs  = (int) config('scrapers.http.retry_base_delay_ms', 500);

        for ($attempt = 1; $attempt <= $retries; $attempt++) {
            $this->throttle($url);

            try {
                $response = $this->client->get($url, [
                    'headers' => ['User-Agent' => $this->randomUserAgent()],
                ]);

                return (string) $response->getBody();
            } catch (RequestException $e) {
                Log::warning('scrape.http.error', [
                    'scraper' => $this->name(),
                    'url'     => $url,
                    'attempt' => $attempt,
                    'status'  => $e->getResponse()?->getStatusCode(),
                    'error'   => $e->getMessage(),
                ]);

                if ($attempt < $retries) {
                    // Exponential backoff: base * 2^(attempt-1) ms.
                    usleep($baseMs * 1000 * (2 ** ($attempt - 1)));
                }
            }
        }

        return null;
    }

    /**
     * Per-domain rate limiting backed by the cache store (driver-agnostic).
     * Ensures at least `rate_limit_seconds` between requests to one host.
     */
    protected function throttle(string $url): void
    {
        $minGap = (float) config('scrapers.http.rate_limit_seconds', 2);

        if ($minGap <= 0) {
            return;
        }

        $host = parse_url($url, PHP_URL_HOST) ?: 'unknown';
        $key  = 'scrape:lasthit:' . $host;

        $last = (float) Cache::get($key, 0.0);
        $wait = ($last + $minGap) - microtime(true);

        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }

        Cache::put($key, microtime(true), now()->addMinutes(5));
    }

    private function randomUserAgent(): string
    {
        return self::USER_AGENTS[array_rand(self::USER_AGENTS)];
    }
}
