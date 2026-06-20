<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

class LinkedInScraper extends BaseScraper
{
    /** Azərbaycan: bütün iş növləri (remote, hybrid, ofis) gətirilir. */
    private const AZ_KEYWORDS = [
        'php laravel azerbaijan',
        'php developer baku',
        'laravel developer azerbaijan',
        'backend developer azerbaijan',
        'php symfony azerbaijan',
    ];

    /** Digər ölkələr: yalnız remote elanlar gətirilir (f_WT=2). */
    private const REMOTE_KEYWORDS = [
        'php laravel',
        'laravel developer',
        'php developer',
        'php symfony',
        'backend developer php',
    ];

    private const MAX_PAGES  = 3;
    private const PAGE_SIZE  = 25;
    private const TIME_RANGE = 'r7776000'; // 90 days

    // LinkedIn f_WT (work type): 1=ofis, 2=remote, 3=hybrid.
    private const REMOTE_WORK_TYPE = '2';
    // LinkedIn-in "Worldwide" geoId-i.
    private const WORLDWIDE_GEO_ID = '92000000';

    public function fetch(): array
    {
        $vacancies = [];

        // 1) Azərbaycan — bütün iş növləri.
        foreach (self::AZ_KEYWORDS as $keyword) {
            $this->scrapeSearch($vacancies, [
                'keywords' => $keyword,
                'location' => 'Azerbaijan',
                'f_TPR'    => self::TIME_RANGE,
            ], 'Azerbaijan');
        }

        // 2) Azərbaycandan başqa ölkələr — yalnız remote.
        foreach (self::REMOTE_KEYWORDS as $keyword) {
            $this->scrapeSearch($vacancies, [
                'keywords' => $keyword,
                'location' => 'Worldwide',
                'geoId'    => self::WORLDWIDE_GEO_ID,
                'f_WT'     => self::REMOTE_WORK_TYPE,
                'f_TPR'    => self::TIME_RANGE,
            ], 'Remote', true);
        }

        return array_values($vacancies);
    }

    /**
     * Verilən axtarış parametrləri ilə LinkedIn nəticələrini səhifə-səhifə tarar.
     *
     * @param  array<string,mixed>  $vacancies   URL → vakansiya (referansla doldurulur)
     * @param  array<string,string|int>  $query   LinkedIn axtarış parametrləri (start əlavə olunur)
     * @param  string  $defaultLocation           location tapılmadıqda istifadə olunan dəyər
     * @param  bool  $remote                       remote axtarışdırsa, location remote kimi işarələnir
     */
    private function scrapeSearch(array &$vacancies, array $query, string $defaultLocation, bool $remote = false): void
    {
        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $url = 'https://www.linkedin.com/jobs/search?' . http_build_query($query + [
                'start' => $page * self::PAGE_SIZE,
            ]);

            $html = $this->get($url);

            if (!$html) {
                break;
            }

            $crawler = new Crawler($html);
            $found   = 0;

            $crawler->filter('.jobs-search__results-list li, .base-card')->each(function (Crawler $node) use (&$vacancies, &$found, $defaultLocation, $remote) {
                try {
                    $titleNode = $node->filter('.base-search-card__title, h3');
                    $title = $titleNode->count() ? trim($titleNode->first()->text()) : '';

                    if (!$title || !$this->isPhpLaravelJob($title)) {
                        return;
                    }

                    $linkNode = $node->filter('a.base-card__full-link, a');
                    $href = $linkNode->count() ? $linkNode->first()->attr('href') : '';

                    if (!$href) {
                        return;
                    }

                    $cleanUrl = strtok($href, '?');

                    $companyNode = $node->filter('.base-search-card__subtitle, .job-result-card__subtitle');
                    $company = $companyNode->count() ? trim($companyNode->first()->text()) : null;

                    // Əvvəlcə dəqiq location node-u, yoxdursa metadata bloku.
                    $locationNode = $node->filter('.job-search-card__location');
                    if (!$locationNode->count()) {
                        $locationNode = $node->filter('.base-search-card__metadata');
                    }
                    $location = $locationNode->count()
                        ? $this->cleanLocation($locationNode->first()->text())
                        : $defaultLocation;

                    // Azərbaycan elanları tam gətirilir; başqa ölkələrdən yalnız remote olanlar.
                    // (AZ axtarışı nəticə az olduqda LinkedIn xarici on-site işləri də qaytarır.)
                    if (!$remote
                        && !$this->isAzerbaijan($location)
                        && !$this->isRemote($title . ' ' . $location)) {
                        return;
                    }

                    // f_WT=2 ilə tapılan elanlar remote-dur; şəhər adı qayıtsa belə remote kimi işarələ.
                    if ($remote && !$this->isRemote($location)) {
                        $location = $location !== '' ? $location . ' (Remote)' : 'Remote';
                    }

                    $vacancies[$cleanUrl] = [
                        'title'    => $title,
                        'company'  => $company,
                        'salary'   => null,
                        'location' => $location,
                        'url'      => $cleanUrl,
                        'source'   => 'linkedin.com',
                    ];
                    $found++;
                } catch (\Exception $e) {
                    // skip malformed nodes
                }
            });

            if ($found === 0) {
                break;
            }

            sleep(2);
        }
    }

    /**
     * LinkedIn metadata mətnindən yalnız lokasiyanı saxlayır.
     * Məs. "Dalian, China Be an early applicant 3 weeks ago" → "Dalian, China".
     */
    private function cleanLocation(string $raw): string
    {
        $loc = trim(preg_replace('/\s+/', ' ', $raw));

        // "Be an early applicant", "Actively Hiring" və nisbi zaman ifadələrindən sonrasını kəs.
        $parts = preg_split(
            '/\s+(?:Be an early applicant|Actively Hiring|\d+\s+(?:second|minute|hour|day|week|month|year)s?\s+ago)\b/i',
            $loc
        );

        return trim($parts[0] ?? $loc);
    }

    /** Lokasiyanın Azərbaycana aid olub-olmadığını yoxlayır. */
    private function isAzerbaijan(string $location): bool
    {
        $loc = mb_strtolower($location);

        foreach (['azerbaijan', 'azərbaycan', 'baku', 'bakı', 'baki'] as $needle) {
            if (str_contains($loc, $needle)) {
                return true;
            }
        }

        return false;
    }

    /** Mətndə remote işarəsi olub-olmadığını yoxlayır. */
    private function isRemote(string $text): bool
    {
        $text = mb_strtolower($text);

        return str_contains($text, 'remote') || str_contains($text, 'uzaqdan');
    }
}
