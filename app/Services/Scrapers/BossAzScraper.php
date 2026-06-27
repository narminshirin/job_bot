<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

class BossAzScraper extends BaseScraper
{
    private const BASE_URL        = 'https://boss.az';
    private const SEARCH_KEYWORDS = [
        'php', 'laravel', 'php developer', 'backend developer',
        'backend', 'symfony', 'web developer', 'full stack',
        'fullstack', 'devops', 'developer',
    ];
    private const MAX_PAGES = 8;

    public function name(): string
    {
        return 'boss.az';
    }

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::SEARCH_KEYWORDS as $keyword) {
            for ($page = 1; $page <= self::MAX_PAGES; $page++) {
                $url  = self::BASE_URL . '/vacancies?search[q]=' . urlencode($keyword) . '&page=' . $page;
                $html = $this->get($url);

                if (!$html) {
                    break;
                }

                $crawler = new Crawler($html);
                $found   = 0;

                $crawler->filter('.results-i')->each(function (Crawler $node) use (&$vacancies, &$found) {
                    try {
                        $titleNode = $node->filter('.results-i-title');
                        $title = $titleNode->count() ? trim($titleNode->text()) : '';

                        if (!$title) {
                            return;
                        }

                        $linkNode = $node->filter('a.results-i-link');
                        $href = $linkNode->count() ? $linkNode->attr('href') : '';
                        $url  = $href ? self::BASE_URL . $href : '';

                        if (!$url) {
                            return;
                        }

                        $companyNode = $node->filter('.results-i-company');
                        $company = $companyNode->count() ? trim($companyNode->text()) : null;

                        $salaryNode = $node->filter('.results-i-salary');
                        $salary = $salaryNode->count() ? trim($salaryNode->text()) : null;

                        $vacancies[$url] = [
                            'title'    => $title,
                            'company'  => $company,
                            'salary'   => $salary,
                            'location' => 'Bakı, Azərbaycan',
                            'url'      => $url,
                            'source'   => 'boss.az',
                        ];
                        $found++;
                    } catch (\Exception $e) {
                        // skip malformed nodes
                    }
                });

                if ($found === 0) {
                    break;
                }
            }
        }

        return array_values($vacancies);
    }
}
