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

    private bool $lastRequestDuplicate = false;

    private bool $lastRequestRejected = false;

    private ?int $lastNetAmount = null;

    public function lastNetAmount(): ?int
    {
        return $this->lastNetAmount;
    }

    public function start(Enrollment $payment, string $phone): string
    {
        $this->lastRequestDuplicate = false;
        $this->lastRequestRejected = false;

        $receiver = self::normalizeMsisdn((string) ($payment->metadata['mopay_receiver'] ?? ''));
        if ($receiver === null) {
            $this->lastRequestRejected = true;

            return 'failed';
        }

        // Collect the payment first; the receiver payout is sent after MoPay reports the net amount.
        return $this->requestStatus($payment, 'POST', '/api/v1/payment', [
            'transactionId' => $payment->provider_reference,
            'account_no' => $phone,
            'title' => 'Réussir TCF Canada',
            'details' => 'Forfait de préparation au TCF Canada',
            'message' => 'TCF Canada',
            'payment_type' => 'momo',
            'currency' => 'RWF',
            'amount' => $payment->payment_amount_minor,
            'transfers' => [],
        ]);
    }

    public function transferToReceiver(Enrollment $payment, int $amount, string $reference): string
    {
        $receiver = self::normalizeMsisdn((string) ($payment->metadata['mopay_receiver'] ?? ''));
        if ($receiver === null || $amount <= 0) {
            return 'failed';
        }

        $lookup = $payment->replicate();
        $lookup->provider_reference = $reference;
        $lookup->payment_amount_minor = $amount;

        return $this->requestStatus($lookup, 'POST', '/api/v1/momo/transfer', [
            'account_no' => $receiver,
            'payment_type' => 'momo',
            'transactionId' => $reference,
            'amount' => $amount,
            'currency' => 'RWF',
            'message' => 'TCF Canada',
        ]);
    }

    public function lastRequestWasDuplicate(): bool
    {
        return $this->lastRequestDuplicate;
    }

    /**
     * The gateway refused to create the payment request, so no approval
     * prompt was sent to the customer's phone.
     */
    public function lastRequestWasRejected(): bool
    {
        return $this->lastRequestRejected;
    }

    public function status(Enrollment $payment): string
    {
        $current = $this->statusForReference($payment, (string) $payment->provider_reference);
        if ($current === 'paid') {
            return 'paid';
        }

        $previous = $payment->metadata['mopay_previous_references'] ?? [];
        $previousPending = false;
        foreach (is_array($previous) ? array_reverse($previous) : [] as $reference) {
            if (! is_string($reference) || $reference === '' || $reference === $payment->provider_reference) {
                continue;
            }

            $status = $this->statusForReference($payment, $reference);
            if ($status === 'paid') {
                return 'paid';
            }
            if ($status === 'pending') {
                $previousPending = true;
            }
        }

        return $current === 'failed' && $previousPending ? 'pending' : $current;
    }

    private function statusForReference(Enrollment $payment, string $reference): string
    {
        $lookup = $payment->replicate();
        $lookup->provider_reference = $reference;

        return $this->requestStatus($lookup, 'GET', '/api/v1/momo/transactionstatus/'.rawurlencode($reference));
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
        if ($method === 'POST' && ! $response->successful()) {
            $errorText = strtolower($response->body());
            $this->lastRequestDuplicate = str_contains($errorText, 'already exists')
                || str_contains($errorText, 'trx id already')
                || str_contains($errorText, 'transaction id already')
                || str_contains($errorText, 'duplicate');

            if ($this->lastRequestDuplicate) {
                return 'pending';
            }

            // A rejected request never reaches the customer's phone. Timeouts and
            // rate limits are left pending because the request may still have arrived.
            if ($response->clientError() && ! in_array($response->status(), [408, 429], true)) {
                $this->lastRequestRejected = true;
                \Illuminate\Support\Facades\Log::warning('MoPay payment request was rejected.', [
                    'reference' => $payment->provider_reference,
                    'http_status' => $response->status(),
                ]);

                return 'failed';
            }

            \Illuminate\Support\Facades\Log::warning('MoPay payment request did not return a successful response.', [
                'reference' => $payment->provider_reference,
                'http_status' => $response->status(),
            ]);
        }

        if (! $response->successful() || ! is_array($body)) {
            return 'pending';
        }

        $transaction = is_array($body['data'] ?? null) ? $body['data'] : $body;
        $reference = $transaction['transactionId'] ?? $transaction['transaction_id'] ?? $transaction['TrxId'] ?? null;
        $amount = $transaction['amount'] ?? $transaction['Amount'] ?? null;
        $charges = $transaction['charges'] ?? $transaction['Charges'] ?? 0;
        $currency = $transaction['currency'] ?? $transaction['Currency'] ?? null;
        $total = is_numeric($amount)
            ? (float) $amount + (is_numeric($charges) ? (float) $charges : 0)
            : null;
        if (($reference !== null && (string) $reference !== $payment->provider_reference)
            || ($total !== null && $total !== (float) $payment->payment_amount_minor)
            || ($currency !== null && strtoupper((string) $currency) !== 'RWF')) {
            return 'pending';
        }
        if (is_numeric($amount)) {
            $this->lastNetAmount = (int) $amount;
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
        if ($statuses->contains(fn (string $value) => in_array($value, ['success', 'successful', 'succeeded', 'completed', 'paid', 'approved'], true))) {
            return 'paid';
        }
        if ($method !== 'GET') {
            return 'pending';
        }

        return 'pending';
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
