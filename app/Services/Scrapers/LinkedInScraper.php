<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;

/**
 * linkedin.com — public guest job-search endpoint.
 *
 * SCRAPER LAYER: extraction only. This class performs NO relevance, remote or
 * geography filtering — it returns every card it can parse and lets the
 * downstream pipeline (Classifier → PolicyEngine) decide what to keep.
 *
 * The keyword/work-type/location query parameters below are ingestion targeting
 * (how we ask the source for results), not business filtering of the output.
 * The one exception is the English-only language screen in parseCard(): LinkedIn's
 * guest search exposes no language parameter, so non-English listings (by their
 * title AND their "About the job" body) can only be excluded here, at ingestion
 * time. The body is read from the per-job detail endpoint.
 */
class LinkedInScraper extends BaseScraper
{
    /**
     * Azerbaijan-targeted searches, restricted to the remote work-type (f_WT=2).
     * On-site/hybrid Baku listings are excluded at ingestion — they would only be
     * dropped by the global_remote_only policy anyway, and skipping them here also
     * avoids a wasted per-card detail-page fetch.
     */
    private const AZ_KEYWORDS = [
        'php laravel azerbaijan',
        'php developer baku',
        'laravel developer azerbaijan',
        'backend developer azerbaijan',
        'php symfony azerbaijan',
    ];

    /** Worldwide searches restricted to the remote work-type (f_WT=2). */
    private const REMOTE_KEYWORDS = [
        'php laravel',
        'laravel developer',
        'php developer',
        'php symfony',
        'backend developer php',
    ];

    // One page only: now that every kept card triggers a detail-page fetch, the
    // first page already yields plenty of jobs per 30-min cycle. Raise with care.
    private const MAX_PAGES  = 1;
    private const PAGE_SIZE  = 25;
    private const TIME_RANGE = 'r604800'; // 7 days (son 1 həftə)

    /** Guest endpoint that returns a single job's "About the job" body. */
    private const JOB_DETAIL_ENDPOINT = 'https://www.linkedin.com/jobs-guest/jobs/api/jobPosting/';

    /**
     * Max share of non-English letters tolerated in the "About the job" body.
     * The title is screened strictly (0); the longer body allows a small share so
     * an otherwise-English post that name-drops "Bakı" or an accented surname is
     * not wrongly dropped.
     */
    private const MAX_FOREIGN_RATIO = 0.12;

    // LinkedIn f_WT (work type): 1=onsite, 2=remote, 3=hybrid.
    private const REMOTE_WORK_TYPE = '2';
    // LinkedIn "Worldwide" geoId.
    private const WORLDWIDE_GEO_ID = '92000000';

    /** Card selectors, tried in order — resilient to LinkedIn markup changes. */
    private const CARD_SELECTORS = '.jobs-search__results-list li, .base-card, div.job-search-card';

    public function name(): string
    {
        return 'linkedin.com';
    }

    public function fetch(): array
    {
        $vacancies = [];

        // 1) Azerbaijan — remote work-type only (on-site/hybrid excluded at ingestion).
        foreach (self::AZ_KEYWORDS as $keyword) {
            $this->scrapeSearch($vacancies, [
                'keywords' => $keyword,
                'location' => 'Azerbaijan',
                'f_WT'     => self::REMOTE_WORK_TYPE,
                'f_TPR'    => self::TIME_RANGE,
            ], 'Azerbaijan', true);
        }

        // 2) Worldwide — remote work-type only.
        foreach (self::REMOTE_KEYWORDS as $keyword) {
            $this->scrapeSearch($vacancies, [
                'keywords' => $keyword,
                'location' => 'Worldwide',
                'geoId'    => self::WORLDWIDE_GEO_ID,
                'f_WT'     => self::REMOTE_WORK_TYPE,
                'f_TPR'    => self::TIME_RANGE,
            ], 'Remote', true);
        }

        return array_values($vacancies);
    }

    /**
     * Paginate a single LinkedIn search and append every parsed card (raw).
     *
     * @param  array<string, array<string,mixed>>  $vacancies  url => row (filled by reference)
     * @param  array<string, string|int>  $query              search params (start is appended)
     * @param  string  $defaultLocation                       fallback when a card has no location
     * @param  bool  $remoteSearch                            true for the f_WT=2 (remote) searches
     */
    private function scrapeSearch(array &$vacancies, array $query, string $defaultLocation, bool $remoteSearch = false): void
    {
        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $url = 'https://www.linkedin.com/jobs/search?' . http_build_query($query + [
                'start' => $page * self::PAGE_SIZE,
            ]);

            $html = $this->get($url);

            if (! $html) {
                break;
            }

            $found = 0;

            (new Crawler($html))
                ->filter(self::CARD_SELECTORS)
                ->each(function (Crawler $node) use (&$vacancies, &$found, $defaultLocation, $remoteSearch) {
                    $row = $this->parseCard($node, $defaultLocation, $remoteSearch, $vacancies);

                    if ($row !== null) {
                        $vacancies[$row['url']] = $row;
                        $found++;
                    }
                });

            // Empty page → end of results for this search.
            if ($found === 0) {
                break;
            }
        }
    }

    /**
     * Extract one card into a raw row, or null if it cannot be parsed.
     * Only the URL and title are mandatory for a usable raw row.
     *
     * @param  array<string, array<string,mixed>>  $seen  already-collected rows (url => row),
     *                                                     used to skip the detail fetch for dups
     * @return array{title:string,company:?string,salary:null,location:string,description:string,url:string,source:string,posted_at:?string}|null
     */
    private function parseCard(Crawler $node, string $defaultLocation, bool $remoteSearch, array $seen): ?array
    {
        try {
            $title = $this->firstText($node, ['.base-search-card__title', 'h3']);
            $href  = $this->firstAttr($node, ['a.base-card__full-link', 'a'], 'href');

            if ($title === '' || $href === '') {
                return null;
            }

            // English-only ingestion: LinkedIn has no guest language filter, so we
            // drop any card whose title is not in English (Azerbaijani, Russian,
            // Turkish, etc.) right here — before any network work.
            if (! $this->isEnglishText($title)) {
                return null;
            }

            $cleanUrl = strtok($href, '?');

            // Already collected (often the same job surfaces across several keyword
            // searches) — skip the expensive detail fetch entirely.
            if (isset($seen[$cleanUrl])) {
                return null;
            }

            // The "About the job" body must also be English. It lives only on the
            // per-job detail page, so fetch it and drop the card if the body is
            // present but not English. An unreachable/empty body is kept (the title
            // is already verified English).
            $jobId       = $this->jobId($node, (string) $cleanUrl);
            $description = $jobId !== null ? $this->fetchAboutTheJob($jobId) : '';

            if ($description !== '' && ! $this->isEnglishText($description, self::MAX_FOREIGN_RATIO)) {
                return null;
            }

            $company  = $this->firstText($node, ['.base-search-card__subtitle', '.job-result-card__subtitle']) ?: null;

            $location = $this->firstText($node, ['.job-search-card__location', '.base-search-card__metadata']);
            $location = $location !== '' ? $this->cleanLocation($location) : $defaultLocation;

            // Source-query context: these cards came from LinkedIn's remote
            // work-type filter, so record that the source labels them remote.
            if ($remoteSearch && ! str_contains(mb_strtolower($location), 'remote')) {
                $location = $location !== '' ? $location . ' (Remote)' : 'Remote';
            }

            return [
                'title'       => $title,
                'company'     => $company,
                'salary'      => null,
                'location'    => $location,
                'description' => $description,
                'url'         => $cleanUrl,
                'source'      => $this->name(),
                'posted_at'   => $this->postedAt($node),
            ];
        } catch (\Exception $e) {
            // Malformed card — skip it, never abort the run.
            return null;
        }
    }

    /**
     * Is the text (mostly) English?
     *
     * Looks at letters only and measures the share written outside ASCII a–z:
     * non-Latin scripts (Cyrillic, Arabic) and Latin diacritics (Azerbaijani
     * ə/ı/ş/ğ, Turkish, German, French, …) — exactly the noise the
     * Azerbaijan-targeted searches return. Punctuation, symbols and digits are
     * ignored so "Node.js / C# Developer (Remote)" still counts. The default
     * threshold (0) is strict for titles; the body passes MAX_FOREIGN_RATIO.
     */
    private function isEnglishText(string $text, float $maxForeignRatio = 0.0): bool
    {
        $letters = preg_replace('/[^\p{L}]/u', '', $text);
        $total   = mb_strlen($letters);

        if ($total === 0) {
            return false;
        }

        // Foreign = any letter that is not ASCII a–z / A–Z.
        $foreign = $total - strlen((string) preg_replace('/[^a-zA-Z]/', '', $letters));

        return ($foreign / $total) <= $maxForeignRatio;
    }

    /**
     * Resolve a card's numeric job id, used to build the detail-page URL.
     * Prefers the job-posting URN on the card, falling back to the trailing
     * numeric id LinkedIn appends to every job-view URL.
     */
    private function jobId(Crawler $node, string $url): ?string
    {
        $urn = (string) ($node->attr('data-entity-urn') ?? '');

        if ($urn === '') {
            $inner = $node->filter('[data-entity-urn]');
            $urn   = $inner->count() ? (string) $inner->first()->attr('data-entity-urn') : '';
        }

        if ($urn !== '' && preg_match('/(\d{6,})/', $urn, $m)) {
            return $m[1];
        }

        return preg_match('/(\d{6,})/', $url, $m) ? $m[1] : null;
    }

    /**
     * Fetch the "About the job" body from the guest job-detail endpoint.
     * Returns '' when the page is unreachable or has no description block.
     */
    private function fetchAboutTheJob(string $jobId): string
    {
        $html = $this->get(self::JOB_DETAIL_ENDPOINT . $jobId);

        if (! $html) {
            return '';
        }

        $node = (new Crawler($html))->filter('.show-more-less-html__markup, .description__text');

        return $node->count() ? trim($node->first()->text()) : '';
    }

    /** First non-empty text among the given selectors. */
    private function firstText(Crawler $node, array $selectors): string
    {
        foreach ($selectors as $selector) {
            $match = $node->filter($selector);
            if ($match->count()) {
                $text = trim($match->first()->text());
                if ($text !== '') {
                    return $text;
                }
            }
        }

        return '';
    }

    /** First present attribute among the given selectors. */
    private function firstAttr(Crawler $node, array $selectors, string $attr): string
    {
        foreach ($selectors as $selector) {
            $match = $node->filter($selector);
            if ($match->count()) {
                $value = $match->first()->attr($attr);
                if ($value) {
                    return $value;
                }
            }
        }

        return '';
    }

    /**
     * Resolve the card's posting date as a Y-m-d string, or null if unknown.
     *
     * Prefers the exact date on the card's <time datetime="YYYY-MM-DD"> element;
     * falls back to the human "X <unit> ago" label (e.g. "3 weeks ago"). RAW
     * extraction only — the recency decision is the PolicyEngine's.
     */
    private function postedAt(Crawler $node): ?string
    {
        $time = $node->filter('time[datetime]');
        if ($time->count()) {
            $dt = trim((string) $time->first()->attr('datetime'));
            if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $dt, $m)) {
                return $m[1];
            }
        }

        // Fallback: relative label anywhere in the card text.
        if (preg_match('/(\d+)\s+(second|minute|hour|day|week|month|year)s?\s+ago/i', $node->text(), $m)) {
            $n = (int) $m[1];

            return match (strtolower($m[2])) {
                'second', 'minute', 'hour' => now()->format('Y-m-d'), // same day
                'day'   => now()->subDays($n)->format('Y-m-d'),
                'week'  => now()->subWeeks($n)->format('Y-m-d'),
                'month' => now()->subMonths($n)->format('Y-m-d'),
                'year'  => now()->subYears($n)->format('Y-m-d'),
                default => null,
            };
        }

        return null;
    }

    /**
     * Keep only the location from LinkedIn metadata text.
     * e.g. "Dalian, China Be an early applicant 3 weeks ago" → "Dalian, China".
     */
    private function cleanLocation(string $raw): string
    {
        $loc = trim((string) preg_replace('/\s+/', ' ', $raw));

        $parts = preg_split(
            '/\s+(?:Be an early applicant|Actively Hiring|\d+\s+(?:second|minute|hour|day|week|month|year)s?\s+ago)\b/i',
            $loc
        );

        return trim($parts[0] ?? $loc);
    }
}
