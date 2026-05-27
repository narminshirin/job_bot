<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

class HelloJobScraper extends BaseScraper
{
    private const BASE_URL        = 'https://hellojob.az';
    private const SEARCH_KEYWORDS = ['php', 'laravel', 'backend', 'web developer', 'symfony', 'fullstack', 'devops'];
    private const MAX_PAGES       = 8;

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::SEARCH_KEYWORDS as $keyword) {
            for ($page = 1; $page <= self::MAX_PAGES; $page++) {
                $url  = self::BASE_URL . '/vacancies?' . http_build_query([
                    's'    => $keyword,
                    'page' => $page,
                ]);
                $html = $this->get($url);

                if (!$html) {
                    break;
                }

                $crawler = new Crawler($html);
                $found   = 0;

                $crawler->filter('.vacancy-box, .job-box, .card')->each(function (Crawler $node) use (&$vacancies, &$found) {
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
