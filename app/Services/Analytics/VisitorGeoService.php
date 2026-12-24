<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class VisitorGeoService
{
    public function locate(?string $ip): array
    {
        $empty = ['country_code' => null, 'country' => null, 'region' => null, 'city' => null, 'isp' => null];

        if ($ip === null || $ip === '' || $this->isPrivate($ip)) {
            $local = $this->isLoopback($ip);
            return $local
                ? ['country_code' => null, 'country' => 'Local', 'region' => null, 'city' => null, 'isp' => null]
                : $empty;
        }

        $cacheKey = 'visitor-geo:'.sha1($ip);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::acceptJson()->connectTimeout(2)->timeout(3)->get('https://ipwho.is/'.rawurlencode($ip));
            $data = $response->json();
            if ($response->successful() && is_array($data) && ($data['success'] ?? true) !== false) {
                $geo = [
                    'country_code' => isset($data['country_code']) ? mb_substr((string) $data['country_code'], 0, 4) : null,
                    'country' => isset($data['country']) ? mb_substr((string) $data['country'], 0, 100) : null,
                    'region' => isset($data['region']) ? mb_substr((string) $data['region'], 0, 120) : null,
                    'city' => isset($data['city']) ? mb_substr((string) $data['city'], 0, 120) : null,
                    'isp' => isset($data['connection']['isp']) ? mb_substr((string) $data['connection']['isp'], 0, 160) : null,
                ];
                Cache::put($cacheKey, $geo, now()->addDay());
                return $geo;
            }
        } catch (Throwable) {
            // Keep analytics non-blocking when the geo service is unavailable.
        }

        Cache::put($cacheKey, $empty, now()->addMinutes(30));
        return $empty;
    }

    public function isInRwanda(?string $ip): bool
    {
        if ($ip === null || $ip === '' || $this->isPrivate($ip)) {
            return app()->environment(['local', 'testing']);
        }

        return strtoupper((string) ($this->locate($ip)['country_code'] ?? '')) === 'RW';
    }

    private function isPrivate(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    private function isLoopback(?string $ip): bool
    {
        return $ip === '127.0.0.1' || $ip === '::1';
    }
}
