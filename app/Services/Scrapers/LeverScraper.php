<?php

namespace App\Services\Scrapers;

/**
 * Lever (jobs.lever.co) — pulsuz public postings API.
 * Endpoint: https://api.lever.co/v0/postings/{slug}?mode=json (top-level JSON array).
 *
 * Şirkət slug-ları config/scrapers.php → ats.lever-dədir.
 */
class LeverScraper extends AtsScraper
{
    public function name(): string
    {
        return 'lever';
    }

    protected function configKey(): string
    {
        return 'lever';
    }

    protected function endpoint(string $slug): string
    {
        return 'https://api.lever.co/v0/postings/' . rawurlencode($slug) . '?mode=json';
    }

    protected function extractJobs(array $payload): array
    {
        // Lever payload artıq elanların düz massividir.
        return $payload;
    }

    protected function mapJob(array $job, string $company, string $source): ?array
    {
        $title = trim((string) ($job['text'] ?? ''));
        $url   = trim((string) ($job['hostedUrl'] ?? $job['applyUrl'] ?? ''));
        if ($title === '' || $url === '') {
            return null;
        }

        $cats     = is_array($job['categories'] ?? null) ? $job['categories'] : [];
        $location = $this->workplaceLabel(
            (string) ($job['workplaceType'] ?? ''),
            (string) ($cats['location'] ?? '')
        );

        // createdAt — millisaniyəli epoch.
        $createdAt = $job['createdAt'] ?? null;
        $postedAt  = is_numeric($createdAt) ? date('Y-m-d', (int) ($createdAt / 1000)) : null;

        return [
            'title'       => $title,
            'company'     => $company,
            'salary'      => null,
            'location'    => $location,
            'description' => $this->htmlToText((string) ($job['descriptionPlain'] ?? $job['description'] ?? '')),
            'url'         => strtok($url, '?'),
            'source'      => $source,
            'posted_at'   => $postedAt,
        ];
    }
}
