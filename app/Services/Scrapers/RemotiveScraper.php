<?php

namespace App\Services\Scrapers;

/**
 * remotive.com — pulsuz, rəsmi public remote-job API (auth tələb etmir).
 *
 * SCRAPER LAYER: yalnız RAW data. `search` parametri mənbəyə sorğu targeting-idir,
 * çıxışın biznes filtrlənməsi DEYİL — saxlamaq/atmaq qərarını downstream
 * PolicyEngine verir (PHP/Laravel/Symfony relevance, remote eligibility, salary).
 *
 * Bütün Remotive elanları remote-dur; coğrafi uyğunluq `candidate_required_location`
 * sahəsindədir (Worldwide / USA Only / Europe ...). Klassifikator remote-i etibarlı
 * görsün deyə location "Remote · {region}" formatına salınır.
 */
class RemotiveScraper extends BaseScraper
{
    private const API_URL = 'https://remotive.com/api/remote-jobs';

    /** Hər biri ayrıca full-text axtarış (API `search` parametri). */
    private const KEYWORDS = ['php', 'laravel', 'symfony'];

    /** Hər açar söz üçün maksimum elan (API `limit` parametri). */
    private const LIMIT = 50;

    public function name(): string
    {
        return 'remotive.com';
    }

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::KEYWORDS as $keyword) {
            $url = self::API_URL . '?' . http_build_query([
                'search' => $keyword,
                'limit'  => self::LIMIT,
            ]);

            $body = $this->get($url);
            if (!$body) {
                continue;
            }

            $data = json_decode($body, true);
            if (!is_array($data) || empty($data['jobs']) || !is_array($data['jobs'])) {
                continue;
            }

            foreach ($data['jobs'] as $job) {
                $row = $this->mapJob($job);
                if ($row !== null) {
                    // url-ə görə dedup (eyni elan bir neçə açar söz nəticəsində çıxa bilər).
                    $vacancies[$row['url']] = $row;
                }
            }
        }

        return array_values($vacancies);
    }

    /**
     * Remotive API obyektini kanonik RAW sətrə çevirir (filtrləmə yoxdur).
     *
     * @param  array<string,mixed>  $job
     * @return array{title:string,company:?string,salary:?string,location:string,description:string,url:string,source:string,posted_at:?string}|null
     */
    private function mapJob(array $job): ?array
    {
        $title = trim((string) ($job['title'] ?? ''));
        $url   = trim((string) ($job['url'] ?? ''));
        if ($title === '' || $url === '') {
            return null;
        }

        $region = trim((string) ($job['candidate_required_location'] ?? '')) ?: 'Worldwide';

        return [
            'title'       => $title,
            'company'     => $this->nullableText($job['company_name'] ?? null),
            'salary'      => $this->nullableText($job['salary'] ?? null),
            // Bütün Remotive elanları remote — klassifikator remote-i görsün deyə işarələ.
            'location'    => 'Remote · ' . $region,
            'description' => $this->htmlToText((string) ($job['description'] ?? '')),
            'url'         => strtok($url, '?'),
            'source'      => $this->name(),
            'posted_at'   => $this->nullableText($job['publication_date'] ?? null),
        ];
    }

    /** HTML təsviri düz mətnə çevirir (teq-ləri silir, entity-ləri açır). */
    private function htmlToText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** Boş və ya yalnız whitespace olan dəyəri null-a çevirir. */
    private function nullableText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim((string) $value);

        return $clean === '' ? null : $clean;
    }
}
