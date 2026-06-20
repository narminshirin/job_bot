<?php

namespace App\Services\Scrapers;

use App\Services\JobRelevanceFilter;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

abstract class BaseScraper
{
    protected Client $client;

    protected JobRelevanceFilter $filter;

    public function __construct()
    {
        $this->filter = new JobRelevanceFilter();

        $this->client = new Client([
            'timeout' => 30,
            'verify' => false,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'az,en-US;q=0.7,en;q=0.3',
            ],
        ]);
    }

    abstract public function fetch(): array;

    protected function get(string $url): ?string
    {
        try {
            $response = $this->client->get($url);
            return (string) $response->getBody();
        } catch (RequestException $e) {
            Log::error(static::class . " fetch error for {$url}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Elan PHP/Laravel fokusuna uyğundurmu (Symfony-only / Magento / Moodle / CakePHP
     * və qeyri-PHP xaric). Bütün scraper-lər eyni qaydadan istifadə etsin deyə
     * {@see JobRelevanceFilter}-ə yönləndirir.
     */
    protected function isPhpLaravelJob(string $title, string $description = ''): bool
    {
        return $this->filter->isRelevant($title, $description);
    }
}
