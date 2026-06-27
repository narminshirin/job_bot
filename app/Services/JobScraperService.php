<?php

namespace App\Services;

use App\Jobs\ScrapeSourceJob;
use App\Models\Vacancy;
use App\Services\Scrapers\ScraperInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ORCHESTRATOR.
 *
 * Wires the pipeline together for every registered source:
 *
 *   Scraper → Normalizer → Classifier → PolicyEngine → Fingerprint → DB
 *
 * It owns no filtering rules of its own (those live in JobPolicyEngine) and no
 * scraping logic (that lives in the scrapers). It only sequences the layers,
 * isolates per-source failures and emits structured logs.
 */
class JobScraperService
{
    public function __construct(
        private JobNormalizer $normalizer,
        private JobClassifier $classifier,
        private JobPolicyEngine $policy,
        private JobFingerprintService $fingerprints,
    ) {}

    /**
     * Registered scraper classes (config-driven — Open/Closed).
     *
     * @return array<int, class-string<ScraperInterface>>
     */
    public function sources(): array
    {
        return config('scrapers.sources', []);
    }

    /**
     * Backward-compatible entry point: run every source synchronously using the
     * configured default scope and return the number of newly inserted rows.
     */
    public function scrapeAndSave(): int
    {
        return $this->scrapeAll($this->defaultScope());
    }

    /**
     * Run every registered source synchronously. Each source is fully isolated:
     * a failing scraper is logged and never breaks the others.
     *
     * @return int total newly inserted rows
     */
    public function scrapeAll(?string $scope = null): int
    {
        if ($scope !== null) {
            $this->policy->assertValidScope($scope);
        }

        $inserted = 0;

        foreach ($this->sources() as $scraperClass) {
            try {
                // $scope null → each source uses its own policy from the config map.
                $result = $this->scrapeSource($this->makeScraper($scraperClass), $scope);
                $inserted += $result->inserted;
            } catch (Throwable $e) {
                Log::error('scrape.source.failed', [
                    'scraper' => $scraperClass,
                    'scope'   => $scope,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        return $inserted;
    }

    /**
     * Dispatch one queued job per registered source (async, non-blocking).
     * Failure isolation and retries are handled by the queue per source.
     *
     * @return int number of jobs dispatched
     */
    public function dispatchAll(?string $scope = null): int
    {
        if ($scope !== null) {
            $this->policy->assertValidScope($scope);
        }

        foreach ($this->sources() as $scraperClass) {
            // Pass scope through (may be null → resolved per-source at run time).
            ScrapeSourceJob::dispatch($scraperClass, $scope);
        }

        return count($this->sources());
    }

    /**
     * Run ONE source through the full pipeline and persist the survivors.
     * May throw (e.g. network failure) — the caller / queue isolates it.
     *
     * @param  string|null  $scope  null → resolve from the per-source policy map
     */
    public function scrapeSource(ScraperInterface $scraper, ?string $scope = null): ScrapeResult
    {
        $name  = $scraper->name();
        $scope = $scope ?? $this->scopeForSource($name);
        $this->policy->assertValidScope($scope);

        $invalid = $skipped = $inserted = $duplicates = 0;

        $raw     = $scraper->fetch();
        $fetched = count($raw);

        foreach ($raw as $rawJob) {
            // 1) Normalize → canonical schema (null = structurally invalid row).
            $job = $this->normalizer->normalize($rawJob);
            if ($job === null) {
                $invalid++;
                continue;
            }

            // 2) Classify (deterministic, no filtering).
            $class = $this->classifier->classify($job);

            // 3) Policy decision — the ONLY filtering step.
            if (! $this->policy->allows($job, $class, $scope)) {
                $skipped++;
                continue;
            }

            // 4) Fingerprint + 5) dedup-safe persist.
            $fingerprint = $this->fingerprints->forJob($job);

            $vacancy = Vacancy::firstOrCreate(
                ['fingerprint' => $fingerprint],
                $job + $class,
            );

            $vacancy->wasRecentlyCreated ? $inserted++ : $duplicates++;
        }

        $result = new ScrapeResult($name, $scope, $fetched, $inserted, $duplicates, $skipped, $invalid);

        Log::info('scrape.source.completed', $result->toArray());

        return $result;
    }

    /** @param  class-string  $scraperClass */
    private function makeScraper(string $scraperClass): ScraperInterface
    {
        $scraper = app($scraperClass);

        if (! $scraper instanceof ScraperInterface) {
            throw new \UnexpectedValueException(
                "{$scraperClass} must implement " . ScraperInterface::class
            );
        }

        return $scraper;
    }

    private function defaultScope(): string
    {
        return (string) config('scrapers.default_scope', JobPolicyEngine::SCOPE_AZ_REMOTE_BLEND);
    }

    /** Resolve a source's policy scope from the config map (with '*' fallback). */
    public function scopeForSource(string $name): string
    {
        $map = (array) config('scrapers.policies', []);

        return $map[$name] ?? $map['*'] ?? $this->defaultScope();
    }
}
