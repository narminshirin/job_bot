<?php

namespace App\Services;

/**
 * DEDUPLICATION — deterministic fingerprinting.
 *
 * fingerprint = md5(strtolower(trim(title + company + url_without_query_params)))
 *
 * The fingerprint is the unique key used to prevent duplicate vacancies across
 * sources and across query-string variants of the same posting URL.
 */
class JobFingerprintService
{
    /**
     * Compute the fingerprint for a normalised job row.
     *
     * @param  array<string, mixed>  $job
     */
    public function forJob(array $job): string
    {
        return $this->make(
            (string) ($job['title'] ?? ''),
            $job['company'] ?? null,
            (string) ($job['url'] ?? ''),
        );
    }

    public function make(string $title, ?string $company, string $url): string
    {
        return md5(strtolower(trim($title . (string) $company . $this->stripQuery($url))));
    }

    /** Drop the query string so URL variants of one posting collapse to one job. */
    private function stripQuery(string $url): string
    {
        $base = strtok($url, '?');

        return $base === false ? $url : $base;
    }
}
