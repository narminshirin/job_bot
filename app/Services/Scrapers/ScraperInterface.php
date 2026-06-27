<?php

namespace App\Services\Scrapers;

/**
 * SCRAPER LAYER — data ingestion only.
 *
 * Implementations fetch raw job data from a single external source and return
 * it untouched. They MUST NOT filter, classify, deduplicate, persist or make
 * any business decision — that all happens downstream in the pipeline
 * (Normalizer → Classifier → PolicyEngine → Fingerprint → DB).
 */
interface ScraperInterface
{
    /**
     * Stable source identifier, used for structured logging and as the
     * `source` value on persisted rows (e.g. "linkedin.com").
     */
    public function name(): string;

    /**
     * Fetch raw job rows. Each row is a plain array with (at least):
     *   title, company, location, description, url, source, salary
     *
     * No filtering. No classification. Return everything the source yields.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetch(): array;
}
