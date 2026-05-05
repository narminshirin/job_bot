<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

class HelloJobScraper extends BaseScraper
{
    private const BASE_URL = 'https://hellojob.az';
    private const SEARCH_KEYWORDS = ['php', 'laravel'];

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::SEARCH_KEYWORDS as $keyword) {
            $url = self::BASE_URL . '/vacancies?s=' . urlencode($keyword);
            $html = $this->get($url);

            if (!$html) {
                continue;
            }

            $crawler = new Crawler($html);

            $crawler->filter('.vacancy-box, .job-box, .card')->each(function (Crawler $node) use (&$vacancies) {
                try {
                    $titleNode = $node->filter('h2, h3, .title, .vacancy-title');
                    $title = $titleNode->count() ? trim($titleNode->first()->text()) : '';

                    if (!$title || !$this->isPhpLaravelJob($title)) {
                        return;
                    }

                    $linkNode = $node->filter('a');
                    $href = $linkNode->count() ? $linkNode->first()->attr('href') : '';

                    if (!$href) {
                        return;
                    }

                    $url = str_starts_with($href, 'http') ? $href : self::BASE_URL . $href;

                    $companyNode = $node->filter('.company, .employer-name');
                    $company = $companyNode->count() ? trim($companyNode->first()->text()) : null;

                    $salaryNode = $node->filter('.salary');
                    $salary = $salaryNode->count() ? trim($salaryNode->first()->text()) : null;

                    $vacancies[$url] = [
                        'title'    => $title,
                        'company'  => $company,
                        'salary'   => $salary,
                        'location' => 'Azərbaycan',
                        'url'      => $url,
                        'source'   => 'hellojob.az',
                    ];
                } catch (\Exception $e) {
                    // skip malformed nodes
                }
            });
        }

        return array_values($vacancies);
    }
}
