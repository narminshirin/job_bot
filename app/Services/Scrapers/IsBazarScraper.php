<?php

namespace App\Services\Scrapers;

class IsBazarScraper extends BaseScraper
{
    private const BASE_URL  = 'https://isbazar.az';
    private const MAX_PAGES = 15;

    public function fetch(): array
    {
        $vacancies = [];

        $keywords = ['php', 'laravel', 'backend', 'developer', 'devops', 'fullstack'];

        foreach ($keywords as $keyword) {
            for ($page = 1; $page <= self::MAX_PAGES; $page++) {
                $url = self::BASE_URL . '/search?' . http_build_query([
                    'q'    => $keyword,
                    'page' => $page,
                ]);

                $html = $this->get($url);

                if (!$html) {
                    break;
                }

                preg_match_all(
                    '#<a[^>]+href="(https?://(?:www\.)?isbazar\.az/[\w\-/]+?-\d+)"[^>]*>(.*?)</a>#si',
                    $html,
                    $matches
                );

                if (empty($matches[1])) {
                    // alternative: /elan/ və ya /job/ pattern
                    preg_match_all(
                        '#<a[^>]+href="(/?(?:elan|job|vacancy)[\w\-/]+)"[^>]*>(.*?)</a>#si',
                        $html,
                        $matches
                    );
                }

                if (empty($matches[1])) {
                    break;
                }

                $found = 0;

                foreach ($matches[1] as $i => $link) {
                    $title = trim(strip_tags($matches[2][$i] ?? ''));
                    $title = preg_replace('/\s+/', ' ', $title);

                    if (!$title || mb_strlen($title) < 5 || mb_strlen($title) > 200) {
                        continue;
                    }

                    if (!$this->isPhpLaravelJob($title)) {
                        continue;
                    }

                    $fullUrl = str_starts_with($link, 'http')
                        ? $link
                        : self::BASE_URL . '/' . ltrim($link, '/');
                    $fullUrl = strtok($fullUrl, '?');

                    $vacancies[$fullUrl] = [
                        'title'    => $title,
                        'company'  => null,
                        'salary'   => null,
                        'location' => 'Azərbaycan',
                        'url'      => $fullUrl,
                        'source'   => 'isbazar.az',
                    ];
                    $found++;
                }

                if ($found === 0) {
                    break;
                }

                sleep(1);
            }
        }

        return array_values($vacancies);
    }
}
