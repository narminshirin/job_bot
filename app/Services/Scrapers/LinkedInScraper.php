<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

class LinkedInScraper extends BaseScraper
{
    private const SEARCH_KEYWORDS = [
        'php laravel azerbaijan',
        'php developer baku',
        'laravel developer azerbaijan',
        'backend developer azerbaijan',
        'php symfony azerbaijan',
    ];
    private const MAX_PAGES  = 3;
    private const PAGE_SIZE  = 25;
    private const TIME_RANGE = 'r7776000'; // 90 days

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::SEARCH_KEYWORDS as $keyword) {
            for ($page = 0; $page < self::MAX_PAGES; $page++) {
                $url = 'https://www.linkedin.com/jobs/search?' . http_build_query([
                    'keywords' => $keyword,
                    'location' => 'Azerbaijan',
                    'f_TPR'    => self::TIME_RANGE,
                    'start'    => $page * self::PAGE_SIZE,
                ]);

                $html = $this->get($url);

                if (!$html) {
                    break;
                }

                $crawler  = new Crawler($html);
                $found    = 0;

                $crawler->filter('.jobs-search__results-list li, .base-card')->each(function (Crawler $node) use (&$vacancies, &$found) {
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

                        $locationNode = $node->filter('.job-search-card__location, .base-search-card__metadata');
                        $location = $locationNode->count() ? trim($locationNode->first()->text()) : 'Azerbaijan';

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

        return array_values($vacancies);
    }
}
