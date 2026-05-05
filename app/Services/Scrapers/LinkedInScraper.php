<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

class LinkedInScraper extends BaseScraper
{
    // LinkedIn public job search (no login required for listings page)
    private const SEARCH_KEYWORDS = ['php laravel azerbaijan', 'php developer baku', 'laravel developer azerbaijan'];

    public function fetch(): array
    {
        $vacancies = [];

        foreach (self::SEARCH_KEYWORDS as $keyword) {
            $url = 'https://www.linkedin.com/jobs/search?' . http_build_query([
                'keywords' => $keyword,
                'location' => 'Azerbaijan',
                'f_TPR'    => 'r604800', // last 7 days
            ]);

            $html = $this->get($url);

            if (!$html) {
                continue;
            }

            $crawler = new Crawler($html);

            $crawler->filter('.jobs-search__results-list li, .base-card')->each(function (Crawler $node) use (&$vacancies) {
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

                    // Strip tracking params, keep clean URL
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
                } catch (\Exception $e) {
                    // skip malformed nodes
                }
            });
        }

        return array_values($vacancies);
    }
}
