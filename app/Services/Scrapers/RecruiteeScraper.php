<?php

namespace App\Services\Scrapers;

/**
 * Recruitee ({slug}.recruitee.com) — pulsuz public offers API.
 * Endpoint: https://{slug}.recruitee.com/api/offers/
 *
 * Şirkət slug-ları config/scrapers.php → ats.recruitee-dədir.
 */
class RecruiteeScraper extends AtsScraper
{
    public function name(): string
    {
        return 'recruitee';
    }

    protected function configKey(): string
    {
        return 'recruitee';
    }

    protected function endpoint(string $slug): string
    {
        return 'https://' . rawurlencode($slug) . '.recruitee.com/api/offers/';
    }

    protected function extractJobs(array $payload): array
    {
        return is_array($payload['offers'] ?? null) ? $payload['offers'] : [];
    }

    protected function mapJob(array $job, string $company, string $source): ?array
    {
        $title = trim((string) ($job['title'] ?? ''));
        $url   = trim((string) ($job['careers_url'] ?? $job['careers_apply_url'] ?? ''));
        if ($title === '' || $url === '') {
            return null;
        }

        // İş rejimi: Recruitee ayrıca remote/hybrid/on_site bool-ları verir.
        $mode = match (true) {
            (bool) ($job['remote']  ?? false) => 'remote',
            (bool) ($job['hybrid']  ?? false) => 'hybrid',
            (bool) ($job['on_site'] ?? false) => 'on-site',
            default                           => '',
        };

        $location = $this->workplaceLabel($mode, (string) ($job['city'] ?? ''));

        return [
            'title'       => $title,
            'company'     => $this->nullableText($job['company_name'] ?? null) ?? $company,
            'salary'      => null,
            'location'    => $location,
            'description' => $this->htmlToText((string) ($job['description'] ?? '')),
            'url'         => strtok($url, '?'),
            'source'      => $source,
            'posted_at'   => $this->nullableText($job['published_at'] ?? null),
        ];
    }
}
