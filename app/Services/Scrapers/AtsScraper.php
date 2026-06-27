<?php

namespace App\Services\Scrapers;

/**
 * ATS BASE — şirkət karyera səhifələri standart recruiting platformalarının
 * (Lever / Workable / Recruitee) pulsuz public JSON API-ları üzərindən oxunur.
 *
 * Bir scraper bir platformanı, platforma isə config-dəki çoxlu şirkət slug-ını
 * idarə edir — yeni şirkət əlavə etmək = config/scrapers.php → `ats` massivinə
 * bir sətir. Hər sətir öz `source`-unu (şirkət domeni) daşıyır; policy isə
 * scraper-in name()-i (platforma) ilə həll olunur.
 *
 * SCRAPER LAYER: yalnız RAW data — filtrləmə downstream PolicyEngine-dədir.
 */
abstract class AtsScraper extends BaseScraper
{
    /** config('scrapers.ats.{configKey}') açarı — bu platformanın slug xəritəsi. */
    abstract protected function configKey(): string;

    /** Bir şirkət slug-ı üçün API URL-i. */
    abstract protected function endpoint(string $slug): string;

    /**
     * Decode edilmiş JSON payload-dan xam iş massivini çıxarır.
     *
     * @param  array<mixed>  $payload
     * @return array<int, mixed>
     */
    abstract protected function extractJobs(array $payload): array;

    /**
     * Bir API iş obyektini kanonik RAW sətrə çevirir (filtrləmə yoxdur).
     *
     * @param  array<string,mixed>  $job
     * @return array{title:string,company:?string,salary:?string,location:string,description:string,url:string,source:string,posted_at:?string}|null
     */
    abstract protected function mapJob(array $job, string $company, string $source): ?array;

    public function fetch(): array
    {
        $rows = [];

        foreach ($this->companies() as $slug => $meta) {
            $body = $this->get($this->endpoint($slug));
            if (!$body) {
                continue;
            }

            $payload = json_decode($body, true);
            if (!is_array($payload)) {
                continue;
            }

            foreach ($this->extractJobs($payload) as $job) {
                if (!is_array($job)) {
                    continue;
                }

                $row = $this->mapJob($job, $meta['name'], $meta['source']);
                if ($row !== null) {
                    // url-ə görə dedup (bir şirkət bir neçə dəfə çıxa bilməz, amma təhlükəsiz).
                    $rows[$row['url']] = $row;
                }
            }
        }

        return array_values($rows);
    }

    /**
     * Config-dən bu platformanın şirkətləri: slug => ['name'=>..., 'source'=>...].
     *
     * @return array<string, array{name:string, source:string}>
     */
    protected function companies(): array
    {
        $out = [];

        foreach ((array) config('scrapers.ats.' . $this->configKey(), []) as $slug => $meta) {
            $meta = (array) $meta;
            $out[(string) $slug] = [
                'name'   => (string) ($meta['name'] ?? $slug),
                'source' => (string) ($meta['source'] ?? $slug),
            ];
        }

        return $out;
    }

    /**
     * İş rejimi + yer mətnini klassifikatorun oxuya biləcəyi location sətrinə salır.
     * DİQQƏT: yalnız şəhər/yer mətni əlavə olunur — ÖLKƏ adı qəsdən qoşulmur ki,
     * worldwide remote elan səhvən "specific_countries" kimi atılmasın.
     */
    protected function workplaceLabel(string $mode, string $place): string
    {
        $label = match (strtolower(trim($mode))) {
            'remote'            => 'Remote',
            'on-site', 'on_site', 'onsite' => 'On-site',
            'hybrid'            => 'Hybrid',
            default             => '', // unspecified/unknown
        };

        $place = trim($place);

        if ($label === '') {
            return $place;
        }

        return $place !== '' ? $label . ' · ' . $place : $label;
    }

    /** HTML mətni düz mətnə çevirir (teq-ləri silir, entity-ləri açır). */
    protected function htmlToText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** Boş və ya yalnız whitespace olan dəyəri null-a çevirir. */
    protected function nullableText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim((string) $value);

        return $clean === '' ? null : $clean;
    }
}
