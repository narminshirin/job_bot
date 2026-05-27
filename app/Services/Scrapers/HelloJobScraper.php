<?php

namespace App\Services\Scrapers;

class HelloJobScraper extends BaseScraper
{
    private const BASE_URL  = 'https://www.hellojob.az';
    private const MAX_PAGES = 20;

    public function fetch(): array
    {
        $vacancies = [];

        // Texnologiya kateqoriyası — bütün IT vakansiyaları burada
        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $url  = self::BASE_URL . '/is-elanlari/texnologiya?page=' . $page;
            $html = $this->get($url);

            if (!$html) {
                break;
            }

            // <a href="/vakansiya/xxx">başlıq</a> şəklində linkləri tap
            preg_match_all(
                '#<a[^>]+href="(https?://(?:www\.)?hellojob\.az/vakansiya/[^"]+)"[^>]*>(.*?)</a>#si',
                $html,
                $matches
            );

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

                $cleanUrl = strtok($link, '?');

                $vacancies[$cleanUrl] = [
                    'title'    => $title,
                    'company'  => null,
                    'salary'   => null,
                    'location' => 'Azərbaycan',
                    'url'      => $cleanUrl,
                    'source'   => 'hellojob.az',
                ];
                $found++;
            }

            if ($found === 0 && $page > 3) {
                // Bu səhifədə uyğun vakansiya yox, amma 3 səhifəyə qədər davam et
                continue;
            }

            sleep(1);
        }

        return array_values($vacancies);
    }
}
