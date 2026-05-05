<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

class IsBazarScraper extends BaseScraper
{
    private const BASE_URL = 'https://isbazar.az';
    private const SEARCH_KEYWORDS = ['php', 'laravel', 'backend'];

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::SEARCH_KEYWORDS as $keyword) {
            $url = self::BASE_URL . '/jobs?search=' . urlencode($keyword);
            $html = $this->get($url);

            if (!$html) {
                continue;
            }

            $crawler = new Crawler($html);

            $crawler->filter('.job-listing, .vacancy, .job-post')->each(function (Crawler $node) use (&$vacancies) {
                try {
                    $titleNode = $node->filter('h2, h3, .job-title, .position');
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

                    $companyNode = $node->filter('.company, .firm');
                    $company = $companyNode->count() ? trim($companyNode->first()->text()) : null;

                    $salaryNode = $node->filter('.salary, .maas');
                    $salary = $salaryNode->count() ? trim($salaryNode->first()->text()) : null;

                    $vacancies[$url] = [
                        'title'    => $title,
                        'company'  => $company,
                        'salary'   => $salary,
                        'location' => 'Azərbaycan',
                        'url'      => $url,
                        'source'   => 'isbazar.az',
                    ];
                } catch (\Exception $e) {
                    // skip malformed nodes
                }
            });
        }

        return array_values($vacancies);
    }
}
