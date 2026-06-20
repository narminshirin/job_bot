<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

/**
 * djinni.co — Şərqi Avropa fokuslu texnoloji iş lövhəsi.
 * Elanların böyük hissəsi beynəlxalq remote olduğu üçün PHP/Laravel remote
 * axtarışı üçün yaxşı mənbədir.
 */
class DjinniScraper extends BaseScraper
{
    private const BASE_URL = 'https://djinni.co';

    // Tam mətn axtarışı + PHP və Laravel primary_keyword kateqoriyaları.
    // primary_keyword təkrar parametr olduğu üçün hazır query string kimi saxlanılır
    // (http_build_query təkrar açarları dəstəkləmir).
    private const SEARCH_QUERY = 'search_type=full-text&primary_keyword=PHP&primary_keyword=Laravel';

    private const MAX_PAGES = 5;

    public function fetch(): array
    {
        $vacancies = [];

        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $url = self::BASE_URL . '/jobs/?' . self::SEARCH_QUERY . '&page=' . $page;

            $html = $this->get($url);

            if (!$html) {
                break;
            }

            $crawler = new Crawler($html);
            $found   = 0;

            $crawler->filter('.job-item')->each(function (Crawler $node) use (&$vacancies, &$found) {
                try {
                    $titleNode = $node->filter('.job-item__position');
                    $title = $titleNode->count() ? trim($titleNode->first()->text()) : '';

                    if (!$title || !$this->isPhpLaravelJob($title)) {
                        return;
                    }

                    $linkNode = $node->filter('a.job_item__header-link');
                    $href = $linkNode->count() ? $linkNode->first()->attr('href') : '';

                    if (!$href) {
                        return;
                    }

                    $url = self::BASE_URL . strtok($href, '?');

                    $companyNode = $node->filter('.job-item__position')->siblings()->filter('.font-weight-500');
                    $company = $companyNode->count() ? trim($companyNode->first()->text()) : null;

                    $vacancies[$url] = [
                        'title'    => $title,
                        'company'  => $company,
                        'salary'   => null,
                        'location' => $this->extractLocation($node),
                        'url'      => $url,
                        'source'   => 'djinni.co',
                    ];
                    $found++;
                } catch (\Exception $e) {
                    // pozulmuş node-ları ötür
                }
            });

            if ($found === 0) {
                break;
            }

            sleep(1);
        }

        return array_values($vacancies);
    }

    /**
     * Kartdan iş rejimini (Full Remote / Office / Hybrid) və coğrafi yeri çıxarır.
     * Remote işarəsi saxlanılır ki, JobRelevanceFilter elanı remote kimi tanısın.
     */
    private function extractLocation(Crawler $node): string
    {
        $text = preg_replace('/\s+/', ' ', $node->text());

        $remote = preg_match('/\b(full remote|part remote|remote)\b/i', $text) === 1;

        $geo = '';
        $geoNode = $node->filter('.location-text');
        if ($geoNode->count()) {
            $geo = trim($geoNode->first()->text());
        }

        if ($remote) {
            return $geo !== '' ? "Remote · {$geo}" : 'Remote';
        }

        return $geo !== '' ? $geo : 'Worldwide';
    }
}
