<?php

namespace App\Services\Scrapers;

/**
 * Workable (apply.workable.com) — pulsuz public widget API.
 * Endpoint: https://apply.workable.com/api/v1/widget/accounts/{slug}?details=true
 * (`details=true` hər elanın description-unu da qaytarır).
 *
 * Şirkət slug-ları config/scrapers.php → ats.workable-dədir.
 */
class WorkableScraper extends AtsScraper
{
    public function name(): string
    {
        return 'workable';
    }

    protected function configKey(): string
    {
        return 'workable';
    }

    protected function endpoint(string $slug): string
    {
        return 'https://apply.workable.com/api/v1/widget/accounts/' . rawurlencode($slug) . '?details=true';
    }

    protected function extractJobs(array $payload): array
    {
        return is_array($payload['jobs'] ?? null) ? $payload['jobs'] : [];
    }

    protected function mapJob(array $job, string $company, string $source): ?array
    {
        $title = trim((string) ($job['title'] ?? ''));
        $url   = trim((string) ($job['url'] ?? $job['application_url'] ?? $job['shortlink'] ?? ''));
        if ($title === '' || $url === '') {
            return null;
        }

        // İş rejimi: açıq `workplace` sahəsi varsa onu, yoxsa `telecommuting` bool-unu.
        $workplace = trim((string) ($job['workplace'] ?? ''));
        if ($workplace === '') {
            $workplace = ((bool) ($job['telecommuting'] ?? false)) ? 'remote' : 'on-site';
        }

        // Yalnız şəhər (ölkə qəsdən qoşulmur — bax AtsScraper::workplaceLabel).
        $location = $this->workplaceLabel($workplace, (string) ($job['city'] ?? ''));

        return [
            'title'       => $title,
            'company'     => $company,
            'salary'      => null,
            'location'    => $location,
            'description' => $this->htmlToText((string) ($job['description'] ?? '')),
            'url'         => strtok($url, '?'),
            'source'      => $source,
            'posted_at'   => $this->nullableText($job['published_on'] ?? $job['created_at'] ?? null),
        ];
    }
}
