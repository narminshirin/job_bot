<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

class JobsearchAzScraper extends BaseScraper
{
    private const BASE_URL        = 'https://jobsearch.az';
    private const SEARCH_KEYWORDS = ['php', 'laravel', 'backend', 'symfony', 'web developer', 'fullstack', 'devops'];
    private const MAX_PAGES       = 8;

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::SEARCH_KEYWORDS as $keyword) {
            for ($page = 1; $page <= self::MAX_PAGES; $page++) {
                $url  = self::BASE_URL . '/vacancies?' . http_build_query([
                    'query' => $keyword,
                    'page'  => $page,
                ]);
                $html = $this->get($url);

                if (!$html) {
                    break;
                }

                $crawler = new Crawler($html);
                $found   = 0;

                $crawler->filter('.vacancy-item, .job-item, article.vacancy')->each(function (Crawler $node) use (&$vacancies, &$found) {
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
                        $found++;
                    } catch (\Exception $e) {
                        // skip malformed nodes
                    }
                });

                if ($found === 0) {
                    break;
                }

                sleep(1);
            }
        }

        return array_values($vacancies);
    }
}
