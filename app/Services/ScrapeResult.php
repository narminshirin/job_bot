<?php

namespace App\Services;

/**
 * Immutable per-source run statistics returned by the orchestrator.
 */
final class ScrapeResult
{
    public function __construct(
        public readonly string $scraper,
        public readonly string $scope,
        public readonly int $fetched = 0,
        public readonly int $inserted = 0,
        public readonly int $duplicates = 0,
        public readonly int $skipped = 0,
        public readonly int $invalid = 0,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'scraper'    => $this->scraper,
            'scope'      => $this->scope,
            'fetched'    => $this->fetched,
            'inserted'   => $this->inserted,
            'duplicates' => $this->duplicates,
            'skipped'    => $this->skipped,
            'invalid'    => $this->invalid,
        ];
    }
}
