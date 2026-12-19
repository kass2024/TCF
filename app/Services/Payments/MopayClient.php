<?php

namespace App\Services\Payments;

use App\Models\Enrollment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class MopayClient
{
    public function configured(): bool
    {
        $url = parse_url((string) config('services.mopay.base_url'));

        return is_array($url)
            && in_array($url['scheme'] ?? null, ['http', 'https'], true)
            && isset($url['host'])
            && ! isset($url['user'])
            && ! isset($url['pass'])
            && $this->hasCredential();
    }

    public function hasCredential(): bool
    {
        return trim((string) config('services.mopay.auth_key')) !== ''
            || trim((string) config('services.mopay.bearer_token')) !== '';
    }

    public static function normalizeMsisdn(string $phone): ?string
    {
        $number = preg_replace('/[\s().-]+/u', '', trim($phone));
        if ($number === null || ! preg_match('/^(?:\+?250|0)?(7[0-9]{8})$/D', $number, $parts)) {
            return null;
        }

        return '250'.$parts[1];
    }

    public function start(Enrollment $payment, string $phone): string
    {
        $receiver = self::normalizeMsisdn((string) ($payment->metadata['mopay_receiver'] ?? ''));
        if ($receiver === null) {
            return 'failed';
        }

        // School uses a single collection with earmarked transfers. Keep the destination from checkout.
        return $this->requestStatus($payment, 'POST', '/api/v1/payment', [
            'transactionId' => $payment->provider_reference,
            'account_no' => $phone,
            'title' => 'Réussir TCF Canada',
            'details' => 'Forfait de préparation au TCF Canada',
            'message' => 'TCF Canada',
            'payment_type' => 'momo',
            'currency' => 'RWF',
            'amount' => $payment->payment_amount_minor,
            'transfers' => [[
                'transactionId' => $payment->provider_reference.'_T1',
                'account_no' => $receiver,
                'amount' => $payment->payment_amount_minor,
                'payment_type' => 'momo',
                'currency' => 'RWF',
                'message' => 'TCF Canada — encaissement',
            ]],
        ]);
    }

    public function status(Enrollment $payment): string
    {
        return $this->requestStatus($payment, 'GET', '/api/v1/momo/transactionstatus/'.rawurlencode($payment->provider_reference));
    }

    private function requestStatus(Enrollment $payment, string $method, string $path, array $payload = []): string
    {
        if (! $this->configured()) {
            return 'pending';
        }

        try {
            $client = $this->client();
            $response = $method === 'POST' ? $client->post($path, $payload) : $client->get($path);
        } catch (ConnectionException) {
            return 'pending';
        }
        $body = $response->json();
        if ($method === 'POST' && $response->clientError() && is_array($body)) {
            foreach (['statusDesc', 'code', 'message', 'error'] as $field) {
                if (is_string($body[$field] ?? null) && stripos($body[$field], 'TARGET_AUTHORIZATION') !== false) {
                    return 'failed';
                }
            }
        }

        if (! $response->successful() || ! is_array($body)) {
            return 'pending';
        }

        $transaction = is_array($body['data'] ?? null) ? $body['data'] : $body;
        $reference = $transaction['transactionId'] ?? $transaction['transaction_id'] ?? null;
        $amount = $transaction['amount'] ?? null;
        $currency = $transaction['currency'] ?? null;
        if (($reference !== null && (string) $reference !== $payment->provider_reference)
            || ($amount !== null && (! is_numeric($amount) || (float) $amount !== (float) $payment->payment_amount_minor))
            || ($currency !== null && strtoupper((string) $currency) !== 'RWF')) {
            return 'pending';
        }

        $statuses = collect([$body, $transaction])->flatMap(fn (array $data) => array_values(array_intersect_key(
            $data, array_flip(['statusDesc', 'status_desc', 'status', 'transactionStatus', 'state', 'payment_status', 'txnStatus', 'momoStatus']),
        )))->filter(fn ($value) => is_string($value) && $value !== '')
            ->map(fn (string $value) => strtolower(trim($value)));

        if ($statuses->contains(fn (string $value) => preg_match('/pending|processing|initiated|waiting|queued|progress|submitted|ongoing/', $value))) {
            return 'pending';
        }
        if ($statuses->contains(fn (string $value) => preg_match('/^(failed|failure|declined|rejected|cancelled|canceled|expired|timeout)(\b|_)/', $value))) {
            return 'failed';
        }
        if ($method !== 'GET') {
            return 'pending';
        }

        return $statuses->contains(fn (string $value) => in_array($value, ['success', 'successful', 'succeeded', 'completed', 'paid', 'approved'], true))
            ? 'paid' : 'pending';
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.mopay.base_url'), '/'))
            ->acceptJson()->asJson()->withoutRedirecting()
            ->withHeaders([
                'Authorization' => $this->authorizationHeader(),
                'category' => config('services.mopay.category'),
            ])
            ->connectTimeout(5)->timeout(12);
    }

    private function authorizationHeader(): string
    {
        $bearer = trim((string) config('services.mopay.bearer_token'));
        if ($bearer !== '') {
            return str_starts_with(strtolower($bearer), 'bearer ') ? $bearer : 'Bearer '.$bearer;
        }

        $cached = Cache::get($this->tokenCacheKey());
        if (is_array($cached) && ! empty($cached['access_token'])
            && ! empty($cached['expires_at']) && time() < ((int) $cached['expires_at'] - 60)) {
            return 'Bearer '.$cached['access_token'];
        }

        $authKey = trim((string) config('services.mopay.auth_key'));
        if ($authKey === '') {
            return '';
        }

        $fallback = Cache::get($this->tokenCacheKey().':fallback');
        if (is_array($fallback) && time() < (int) ($fallback['until'] ?? 0)) {
            return $authKey;
        }

        $token = $this->fetchAccessToken($authKey);
        if ($token !== null) {
            return 'Bearer '.$token;
        }

        Cache::put($this->tokenCacheKey().':fallback', ['until' => time() + 300], 300);

        return $authKey;
    }

    private function fetchAccessToken(string $authKey): ?string
    {
        $basicCredential = $authKey;
        if (stripos($basicCredential, 'basic ') === 0) {
            $basicCredential = trim(substr($basicCredential, 6));
        }

        $base = rtrim((string) config('services.mopay.base_url'), '/');
        $urls = array_values(array_unique(array_filter([
            config('services.mopay.token_url'),
            $base !== '' ? $base.'/token' : null,
            $base !== '' ? preg_replace('#^http://#i', 'https://', $base).'/token' : null,
            'https://preproduction-gateway.bizao.com/token',
        ])));

        foreach ($urls as $url) {
            try {
                $response = Http::acceptJson()->asForm()
                    ->withHeaders(['Authorization' => 'Basic '.$basicCredential])
                    ->connectTimeout(5)->timeout(10)
                    ->post($url, ['grant_type' => 'client_credentials']);

                $body = $response->json();
                if (! $response->successful() || ! is_array($body) || empty($body['access_token'])) {
                    continue;
                }

                $expiresIn = max(60, (int) ($body['expires_in'] ?? 3600));
                Cache::put($this->tokenCacheKey(), [
                    'access_token' => (string) $body['access_token'],
                    'expires_at' => time() + $expiresIn,
                ], $expiresIn);

                return (string) $body['access_token'];
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    private function tokenCacheKey(): string
    {
        return 'mopay:token:'.sha1((string) config('services.mopay.base_url').'|'.(string) config('services.mopay.auth_key'));
    }
}
