<?php

namespace App\Services\Scrapers;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

abstract class BaseScraper
{
    protected Client $client;

    public function __construct()
    {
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

    protected function isPhpLaravelJob(string $title, string $description = ''): bool
    {
        $keywords = [
            'php', 'laravel', 'symfony', 'wordpress',
            'backend developer', 'back-end developer', 'backend engineer',
            'web developer', 'php developer',
            'full stack', 'fullstack', 'full-stack',
            'devops', 'dev ops', 'site reliability', 'sre',
            'docker', 'kubernetes', 'ci/cd', 'jenkins',
            'linux administrator', 'system administrator',
        ];

        $text = strtolower($title . ' ' . $description);

        foreach ($keywords as $keyword) {
            if (str_contains($text, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
