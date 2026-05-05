<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

class JobsearchAzScraper extends BaseScraper
{
    private const BASE_URL = 'https://jobsearch.az';
    private const SEARCH_KEYWORDS = ['php', 'laravel', 'backend'];

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::SEARCH_KEYWORDS as $keyword) {
            $url = self::BASE_URL . '/vacancies?query=' . urlencode($keyword);
            $html = $this->get($url);

            if (!$html) {
                continue;
            }

            $crawler = new Crawler($html);

            $crawler->filter('.vacancy-item, .job-item, article.vacancy')->each(function (Crawler $node) use (&$vacancies) {
                try {
                    $titleNode = $node->filter('h3, h2, .vacancy-name, .job-title');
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

                    $companyNode = $node->filter('.company-name, .employer');
                    $company = $companyNode->count() ? trim($companyNode->first()->text()) : null;

                    $salaryNode = $node->filter('.salary, .wage');
                    $salary = $salaryNode->count() ? trim($salaryNode->first()->text()) : null;

                    $vacancies[$url] = [
                        'title'    => $title,
                        'company'  => $company,
                        'salary'   => $salary,
                        'location' => 'Azərbaycan',
                        'url'      => $url,
                        'source'   => 'jobsearch.az',
                    ];
                } catch (\Exception $e) {
                    // skip malformed nodes
                }
            });
        }

        return array_values($vacancies);
    }
}
