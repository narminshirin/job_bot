<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

/**
 * djinni.co — Şərqi Avropa fokuslu texnoloji iş lövhəsi.
 *
 * SCRAPER LAYER: yalnız RAW data. Filtrləmə yoxdur — axtarış parametrləri
 * (remote, worldwide, exp junior→senior, english pre/intermediate/upper) mənbəyə
 * sorğu targeting-idir, çıxışın biznes filtrlənməsi deyil. Saxlamaq/atmaq qərarını
 * downstream PolicyEngine verir.
 */
class DjinniScraper extends BaseScraper
{
    private const BASE_URL = 'https://djinni.co';

    /**
     * Sabit axtarış parametrləri (təkrarlanan açarlar olduğu üçün hazır query
     * string kimi saxlanılır — http_build_query təkrar açarları dəstəkləmir).
     * all_keywords və page əlavə olunur.
     */
    private const QUERY = 'search_type=basic-search'
        . '&exp_level=no_exp&exp_level=1y&exp_level=2y&exp_level=3y&exp_level=4y&exp_level=5y&exp_level=6y&exp_level=7y'
        . '&employment=remote'
        . '&english_level=pre&english_level=intermediate&english_level=upper'
        . '&region=worldwide';

    /** Laravel OR PHP OR Symfony (hər biri ayrıca full-text axtarış). */
    private const KEYWORDS = ['Laravel', 'PHP', 'Symfony'];

    private const MAX_PAGES = 5;

    public function name(): string
    {
        return 'djinni.co';
    }

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::KEYWORDS as $keyword) {
            for ($page = 1; $page <= self::MAX_PAGES; $page++) {
                $url = self::BASE_URL . '/jobs/?all_keywords=' . rawurlencode($keyword)
                    . '&' . self::QUERY . '&page=' . $page;

                $html = $this->get($url);
                if (!$html) {
                    break;
                }

                $before = count($vacancies);

                (new Crawler($html))->filter('.job-item')->each(function (Crawler $node) use (&$vacancies) {
                    $row = $this->parseCard($node);
                    if ($row !== null) {
                        $vacancies[$row['url']] = $row;
                    }
                });

                // Yeni elan əlavə olunmadısa, nəticələr bitib — paginasiyanı dayandır.
                // (Djinni nəticələr tükənəndə eyni/əlaqəsiz elanlarla doldurur.)
                if (count($vacancies) === $before) {
                    break;
                }
            }
        }

        // RAW zənginləşdirmə: detal səhifəsindən dərc tarixi (recency) + "Required
        // languages" bloku (məs. "Ukrainian — Native") təsvirə əlavə olunur ki,
        // downstream classifier dil tələbini görsün.
        foreach ($vacancies as $url => $row) {
            $detail = $this->fetchDetail($url);

            $vacancies[$url]['posted_at'] = $detail['posted_at'];

            if ($detail['languages'] !== '') {
                $vacancies[$url]['description'] = trim($row['description'] . ' Required languages: ' . $detail['languages']);
            }
        }

        return array_values($vacancies);
    }

    /**
     * Detal səhifəsindən dərc tarixi + dil tələblərini çıxarır.
     *
     * @return array{posted_at:?string, languages:string}
     */
    private function fetchDetail(string $url): array
    {
        $detail = ['posted_at' => null, 'languages' => ''];

        $html = $this->get($url);
        if (!$html) {
            return $detail;
        }

        $plain = (string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES));

        // Dərc tarixi: "Published/Reposted <gün> <ay> [<il>]".
        if (preg_match('/(?:Published|Reposted)\s+(\d{1,2}\s+[A-Za-z]+)(?:\s+(\d{4}))?/u', $plain, $m)) {
            $hasYear = isset($m[2]) && $m[2] !== '';
            $year    = $hasYear ? $m[2] : date('Y');

            $date = \DateTime::createFromFormat('j F Y', $m[1] . ' ' . $year)
                ?: \DateTime::createFromFormat('j M Y', $m[1] . ' ' . $year);

            if ($date) {
                // İl göstərilməyibsə və tarix gələcəkdədirsə, ötən ilə aiddir.
                if (!$hasYear && $date > new \DateTime()) {
                    $date->modify('-1 year');
                }
                $detail['posted_at'] = $date->format('Y-m-d');
            }
        }

        // "Required languages" bloku (növbəti bölməyə qədər ~160 simvol).
        if (preg_match('/Required languages\b(.{0,160})/iu', $plain, $lm)) {
            $detail['languages'] = trim($lm[1]);
        }

        return $detail;
    }

    /**
     * Bir kartı RAW sətrə çevirir (filtrləmə yoxdur).
     *
     * @return array{title:string,company:?string,salary:?string,location:string,description:string,url:string,source:string}|null
     */
    private function parseCard(Crawler $node): ?array
    {
        try {
            $titleN = $node->filter('.job-item__position');
            $title  = $titleN->count() ? trim($titleN->first()->text()) : '';

            $linkN = $node->filter('a.job_item__header-link, a[href*="/jobs/"]');
            $href  = $linkN->count() ? $linkN->first()->attr('href') : '';
            if ($title === '' || $href === '') {
                return null;
            }
            $url = self::BASE_URL . strtok($href, '?');

            // Tam (kəsilməmiş) təsvir kartın içində gizli div-də olur.
            $descN = $node->filter('.js-original-text');
            if (!$descN->count()) {
                $descN = $node->filter('.js-truncated-text');
            }
            $description = $descN->count()
                ? trim((string) preg_replace('/\s+/', ' ', $descN->first()->text()))
                : '';

            $cardText = trim((string) preg_replace('/\s+/', ' ', $node->text()));

            return [
                'title'       => $title,
                'company'     => $this->extractCompany($cardText, $title),
                'salary'      => $this->extractSalary($cardText),
                'location'    => $this->extractMeta($cardText),
                'description' => $description,
                'url'         => $url,
                'source'      => $this->name(),
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    /** Şirkət adı: başlıqla maaş/remote markeri arasındakı mətn. */
    private function extractCompany(string $cardText, string $title): ?string
    {
        $rest = trim((string) preg_replace('/^' . preg_quote($title, '/') . '/u', '', $cardText));
        // İlk marker-ə qədər kəs: $$$$, $, Full Remote, Remote, Office, Part remote, ·
        $rest = (string) preg_split('/\s+(?:\$+|Full Remote|Part remote|Office\b|Remote\b|·)/u', $rest)[0];
        $rest = trim($rest);

        return $rest !== '' ? mb_substr($rest, 0, 120) : null;
    }

    /** Maaş: $NNNN göstərilibsə onu, gizlidirsə ($$$$) null. */
    private function extractSalary(string $cardText): ?string
    {
        if (preg_match('/\$\s?\d[\d  .,]*(?:\s?[–-]\s?\$?\d[\d  .,]*)?/u', $cardText, $m)) {
            return trim($m[0]);
        }

        return null;
    }

    /**
     * Meta sətri: iş rejimi + region (məs. "Full Remote · Worldwide").
     * Classifier remote + worldwide(→available) təyin etsin deyə location-a qoyulur.
     */
    private function extractMeta(string $cardText): string
    {
        if (preg_match('/(Full Remote|Part remote|Office work|Office|Remote)\b(.*?)(?=\d+\s+years|English|Domain|Summary|$)/u', $cardText, $m)) {
            $meta   = trim($m[0]);
            $tokens = array_map('trim', explode('·', $meta));
            // İş rejimi + region (ilk iki token kifayətdir).
            $meta = implode(' · ', array_slice(array_filter($tokens), 0, 2));

            return $meta !== '' ? $meta : 'Worldwide';
        }

        return 'Worldwide';
    }
}
