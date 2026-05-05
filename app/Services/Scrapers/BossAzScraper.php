<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

class BossAzScraper extends BaseScraper
{
    private const BASE_URL = 'https://boss.az';
    private const SEARCH_KEYWORDS = ['php', 'laravel', 'php developer', 'backend developer'];

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::SEARCH_KEYWORDS as $keyword) {
            $url = self::BASE_URL . '/vacancies?search%5Bq%5D=' . urlencode($keyword);
            $html = $this->get($url);

            if (!$html) {
                continue;
            }

            $crawler = new Crawler($html);

            $crawler->filter('.results-i')->each(function (Crawler $node) use (&$vacancies) {
                try {
                    $titleNode = $node->filter('.results-i-title');
                    $title = $titleNode->count() ? trim($titleNode->text()) : '';

                    if (!$title || !$this->isPhpLaravelJob($title)) {
                        return;
                    }

                    $linkNode = $node->filter('a.results-i-link');
                    $href = $linkNode->count() ? $linkNode->attr('href') : '';
                    $url = $href ? self::BASE_URL . $href : '';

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
                } catch (\Exception $e) {
                    // skip malformed nodes
                }
            });
        }

        return array_values($vacancies);
    }
}
