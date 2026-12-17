<?php

namespace App\Services\Stripe;

/**
 * Small Stripe client covering exactly what the platform needs: Checkout
 * Sessions and webhook signature verification. Keeping it dependency-free
 * avoids shipping the full SDK in a frontend-focused repository.
 */
class StripeClient
{
    public function __construct(
        private readonly ?string $secret = null,
        private readonly ?string $webhookSecret = null,
    ) {
    }

    public static function fromConfig(): self
    {
        return new self(
            config('services.stripe.secret'),
            config('services.stripe.webhook_secret'),
        );
    }

    public function isConfigured(): bool
    {
        return is_string($this->secret)
            && (str_starts_with($this->secret, 'sk_') || str_starts_with($this->secret, 'rk_'));
    }

    public function paymentMode(): ?string
    {
        return match (true) {
            preg_match('/^(sk|rk)_test_/', (string) $this->secret) === 1 => 'test',
            preg_match('/^(sk|rk)_live_/', (string) $this->secret) === 1 => 'live',
            default => null,
        };
    }

    public function createCheckoutSession(array $payload): array
    {
        return $this->request('POST', '/v1/checkout/sessions', $payload);
    }

    public function retrieveCheckoutSession(string $id): array
    {
        return $this->request('GET', '/v1/checkout/sessions/'.rawurlencode($id));
    }

    public function verifyWebhookSignature(string $payload, ?string $header, int $tolerance = 300): bool
    {
        if (! is_string($this->webhookSecret) || $this->webhookSecret === '' || ! is_string($header) || $header === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

            if ($key === 't') {
                $timestamp = $value;
            }

            if ($key === 'v1' && is_string($value) && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === [] || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $this->webhookSecret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    private function request(string $method, string $path, array $payload = []): array
    {
        if (! $this->isConfigured()) {
            throw new StripeException('Le paiement Stripe n’est pas configuré.');
        }

        $handle = curl_init('https://api.stripe.com'.$path);

        if ($handle === false) {
            throw new StripeException('Impossible d’initialiser la connexion Stripe.');
        }

        $headers = [
            'Authorization: Bearer '.$this->secret,
            'Accept: application/json',
        ];

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers,
        ]);

        if ($method === 'POST') {
            curl_setopt($handle, CURLOPT_POST, true);
            curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($this->flatten($payload)));
            curl_setopt($handle, CURLOPT_HTTPHEADER, [...$headers, 'Content-Type: application/x-www-form-urlencoded']);
        }

        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($body === false) {
            throw new StripeException('Impossible de joindre Stripe : '.$error);
        }

        $decoded = json_decode($body, true);

        if ($status >= 400) {
            $message = is_array($decoded) ? ($decoded['error']['message'] ?? null) : null;
            throw new StripeException($message ?? 'Erreur Stripe ('.$status.').');
        }

        if (! is_array($decoded)) {
            throw new StripeException('Réponse Stripe invalide.');
        }

        return $decoded;
    }

    private function flatten(array $data, string $prefix = ''): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $name = $prefix === '' ? (string) $key : $prefix.'['.$key.']';

            if (is_array($value)) {
                $result += $this->flatten($value, $name);
            } elseif ($value !== null) {
                $result[$name] = is_bool($value) ? ($value ? '1' : '0') : $value;
            }
        }

        return $result;
    }
}
