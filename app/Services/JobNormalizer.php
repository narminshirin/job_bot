<?php

namespace App\Services;

/**
 * NORMALIZATION LAYER.
 *
 * Converts any scraper's raw output into the unified canonical schema and
 * cleans inconsistent formatting. It performs NO filtering and NO business
 * decisions — it only standardises shape and whitespace.
 *
 * Canonical schema:
 *   title, company, location, description, url, source, salary
 */
class JobNormalizer
{
    /**
     * Normalise a single raw job row.
     *
     * Returns null when a structurally invalid row (missing title or url) is
     * encountered, so the orchestrator can count it as skipped rather than
     * persisting garbage. This is data hygiene, not business filtering.
     *
     * @param  array<string, mixed>  $raw
     * @return array{title:string,company:?string,location:?string,description:string,url:string,source:string,salary:?string,posted_at:?string}|null
     */
    public function normalize(array $raw): ?array
    {
        $title = $this->cleanText((string) ($raw['title'] ?? ''));
        $url   = trim((string) ($raw['url'] ?? ''));

        if ($title === '' || $url === '') {
            return null;
        }

        return [
            'title'       => $title,
            'company'     => $this->cleanNullable($raw['company'] ?? null),
            'location'    => $this->cleanNullable($raw['location'] ?? null),
            'description' => $this->cleanText((string) ($raw['description'] ?? '')),
            'url'         => $url,
            'source'      => $this->cleanText((string) ($raw['source'] ?? 'unknown')) ?: 'unknown',
            'salary'      => $this->cleanNullable($raw['salary'] ?? null),
            // Pass-through (date string or null) — used for recency policy.
            'posted_at'   => isset($raw['posted_at']) && $raw['posted_at'] !== '' ? $raw['posted_at'] : null,
        ];
    }

    /** Trim and collapse internal whitespace runs to single spaces. */
    private function cleanText(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }

    /** Like cleanText but maps empty results to null (for optional fields). */
    private function cleanNullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = $this->cleanText((string) $value);

        return $clean === '' ? null : $clean;
    }
}
