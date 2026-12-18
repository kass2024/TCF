<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class PcloudBankMedia
{
    public function cache(string $path, int $expectedBytes): bool
    {
        $token = config('services.pcloud.access_token');
        if (! $token || $expectedBytes < 1 || ! preg_match('~\Apcloud-bank/mirror/([0-9]+)\z~', $path, $match)) {
            return false;
        }

        return Cache::lock('tcf-pcloud-file:'.$match[1], 85)->block(20, function () use ($path, $expectedBytes, $token, $match): bool {
            $disk = Storage::disk('local');
            if ($disk->exists($path) && $disk->size($path) === $expectedBytes) {
                return true;
            }

            $disk->makeDirectory(dirname($path));
            $target = $disk->path($path);
            $temporary = tempnam(dirname($target), 'pcloud-');
            if ($temporary === false) {
                return false;
            }

            try {
                $link = Http::acceptJson()->withoutRedirecting()->connectTimeout(10)->timeout(28)
                    ->get('https://api.pcloud.com/getfilelink', ['fileid' => $match[1], 'access_token' => $token])->json();

                $host = $link['hosts'][0] ?? '';
                $remotePath = $link['path'] ?? '';
                if (($link['result'] ?? null) !== 0 || ! preg_match('/\A(?:[a-z0-9-]+\.)+pcloud\.com\z/i', $host)
                    || ! str_starts_with($remotePath, '/')) {
                    return false;
                }

                $response = Http::withoutRedirecting()->connectTimeout(10)->timeout(45)->sink($temporary)->get('https://'.$host.$remotePath);
                $complete = $response->ok();
                $response->toPsrResponse()->getBody()->close();
                clearstatcache(true, $temporary);
                if (! $complete || filesize($temporary) !== $expectedBytes) {
                    return false;
                }

                return rename($temporary, $target);
            } catch (ConnectionException) {
                return false;
            } finally {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        });
    }
}
