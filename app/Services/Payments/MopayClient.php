<?php

namespace App\Services\Payments;

use App\Models\Enrollment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class MopayClient
{
    public function configured(): bool
    {
        $url = parse_url((string) config('services.mopay.base_url'));

        return is_array($url) && ($url['scheme'] ?? null) === 'https' && isset($url['host'])
            && ! isset($url['user']) && ! isset($url['pass']) && $this->hasCredential();
    }

    public function hasCredential(): bool
    {
        return trim((string) config('services.mopay.auth_key')) !== ''
            || trim((string) config('services.mopay.bearer_token')) !== '';
    }

    public function start(Enrollment $payment, string $phone): string
    {
        return $this->requestStatus($payment, 'POST', '/api/v2/momo/debit', [
            'account_no' => $phone,
            'payment_type' => 'momo',
            'message' => 'TCF Canada',
            'transactionId' => $payment->provider_reference,
            'currency' => 'RWF',
            'amount' => $payment->payment_amount_minor,
            'country_code' => 'rw',
            'mno' => config('services.mopay.operator'),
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
        $bearer = trim((string) config('services.mopay.bearer_token'));
        $authorization = $bearer === '' ? config('services.mopay.auth_key')
            : (str_starts_with(strtolower($bearer), 'bearer ') ? $bearer : 'Bearer '.$bearer);

        return Http::baseUrl(rtrim(config('services.mopay.base_url'), '/'))
            ->acceptJson()->asJson()->withoutRedirecting()
            ->withHeaders(['Authorization' => $authorization, 'category' => config('services.mopay.category')])
            ->connectTimeout(5)->timeout(12);
    }
}
