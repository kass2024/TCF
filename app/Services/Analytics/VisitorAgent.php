<?php

namespace App\Services\Analytics;

class VisitorAgent
{
    public static function parse(?string $userAgent): array
    {
        $ua = (string) $userAgent;

        $device = match (true) {
            preg_match('/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegram|preview|headless/i', $ua) === 1 => 'bot',
            preg_match('/ipad|tablet|playbook|silk/i', $ua) === 1 => 'tablet',
            preg_match('/mobile|iphone|ipod|android.*mobile|windows phone/i', $ua) === 1 => 'mobile',
            default => 'desktop',
        };

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') && ! str_contains($ua, 'Chromium') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Autre',
        };

        $os = match (true) {
            preg_match('/iphone|ipad|ipod/i', $ua) === 1 => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Autre',
        };

        return compact('device', 'browser', 'os');
    }

    public static function isBot(?string $userAgent): bool
    {
        return self::parse($userAgent)['device'] === 'bot';
    }

    public static function referrerData(?string $referrer, string $currentHost): array
    {
        $referrer = trim((string) $referrer);
        if ($referrer === '') {
            return ['host' => null, 'keyword' => null];
        }

        $parts = parse_url($referrer);
        $host = isset($parts['host']) ? preg_replace('/^www\./i', '', strtolower($parts['host'])) : null;
        if ($host !== null && $host === strtolower($currentHost)) {
            return ['host' => null, 'keyword' => null];
        }

        $keyword = null;
        if (isset($parts['query'])) {
            parse_str($parts['query'], $query);
            foreach (['q', 'query', 'search', 'keyword', 'p'] as $key) {
                if (isset($query[$key]) && is_string($query[$key]) && trim($query[$key]) !== '') {
                    $keyword = mb_substr(trim($query[$key]), 0, 190);
                    break;
                }
            }
        }

        return ['host' => $host, 'keyword' => $keyword];
    }
}
