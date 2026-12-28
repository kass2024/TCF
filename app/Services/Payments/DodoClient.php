<?php

namespace App\Services\Payments;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\User;

/**
 * Minimal Dodo Payments client covering Checkout Sessions, payment lookup
 * and Standard Webhooks signature verification.
 */
class DodoClient
{
    public const PAYMENT_METHOD_TYPES = [
        'credit',
        'debit',
        'apple_pay',
        'google_pay',
        'stripe_link',
        'amazon_pay',
        'cashapp',
        'ach',
        'klarna',
        'afterpay_clearpay',
        'interac',
        'momo',
        'momo_atm',
        'mobile_pay',
        'eft',
        'instant_bank_transfer',
        'mifinity',
        'upi_intent',
        'ideal',
        'bancontact_card',
        'eps',
        'multibanco',
        'blik',
        'przelewy24',
        'mb_way',
        'oxxo',
        'samsung_pay',
        'sepa',
        'satispay',
        'payco',
        'naver_pay',
        'kakao_pay',
        'revolut_pay',
        'billie',
        'pix',
        'we_chat_pay',
        'gcash',
        'ali_pay_hk',
        'fps',
        'touch_n_go',
    ];

    private const REGIONAL_BILLING = [
        'cashapp' => ['country' => 'US', 'currency' => 'USD'],
        'ach' => ['country' => 'US', 'currency' => 'USD'],
        'klarna' => ['country' => 'US', 'currency' => 'USD'],
        'afterpay_clearpay' => ['country' => 'US', 'currency' => 'USD'],
        'interac' => ['country' => 'CA', 'currency' => 'CAD'],
        'momo' => ['country' => 'RW'],
        'momo_atm' => ['country' => 'RW'],
        'mobile_pay' => ['country' => 'RW'],
        'eft' => ['country' => 'ZA', 'currency' => 'ZAR'],
        'instant_bank_transfer' => ['country' => 'NG', 'currency' => 'NGN'],
        'upi_intent' => ['country' => 'IN', 'currency' => 'INR'],
        'ideal' => ['country' => 'NL', 'currency' => 'EUR'],
        'bancontact_card' => ['country' => 'BE', 'currency' => 'EUR'],
        'eps' => ['country' => 'AT', 'currency' => 'EUR'],
        'multibanco' => ['country' => 'PT', 'currency' => 'EUR'],
        'mb_way' => ['country' => 'PT', 'currency' => 'EUR'],
        'blik' => ['country' => 'PL', 'currency' => 'PLN'],
        'przelewy24' => ['country' => 'PL', 'currency' => 'EUR'],
        'oxxo' => ['country' => 'MX', 'currency' => 'MXN'],
        'samsung_pay' => ['country' => 'KR', 'currency' => 'KRW'],
        'kakao_pay' => ['country' => 'KR', 'currency' => 'KRW'],
        'naver_pay' => ['country' => 'KR', 'currency' => 'KRW'],
        'payco' => ['country' => 'KR', 'currency' => 'KRW'],
        'sepa' => ['country' => 'FR', 'currency' => 'EUR'],
        'satispay' => ['country' => 'IT', 'currency' => 'EUR'],
        'revolut_pay' => ['country' => 'GB', 'currency' => 'GBP'],
        'billie' => ['country' => 'GB', 'currency' => 'GBP'],
        'pix' => ['country' => 'BR', 'currency' => 'BRL'],
        'we_chat_pay' => ['country' => 'CN', 'currency' => 'CNY'],
        'gcash' => ['country' => 'PH', 'currency' => 'PHP'],
        'ali_pay_hk' => ['country' => 'HK', 'currency' => 'HKD'],
        'fps' => ['country' => 'HK', 'currency' => 'HKD'],
        'touch_n_go' => ['country' => 'MY', 'currency' => 'MYR'],
    ];

    public function __construct(
        private readonly ?string $apiKey = null,
        private readonly ?string $webhookKey = null,
        private readonly ?string $baseUrl = null,
    ) {
    }

    public static function fromConfig(): self
    {
        return new self(
            config('services.dodo.api_key'),
            config('services.dodo.webhook_key'),
            config('services.dodo.base_url'),
        );
    }

    public function isConfigured(): bool
    {
        $key = trim((string) $this->apiKey);

        return str_starts_with($key, 'dodo_test_') || str_starts_with($key, 'dodo_live_');
    }

    public function paymentMode(): ?string
    {
        return match (true) {
            str_starts_with(trim((string) $this->apiKey), 'dodo_test_') => 'test',
            str_starts_with(trim((string) $this->apiKey), 'dodo_live_') => 'live',
            default => null,
        };
    }

    public function webhookConfigured(): bool
    {
        return trim((string) $this->webhookKey) !== '';
    }

    public function productIdFor(Plan $plan): ?string
    {
        $products = config('services.dodo.products', []);

        foreach ([$plan->slug, $plan->group_key.':'.$plan->slug] as $key) {
            $product = $products[$key] ?? null;

            if (is_string($product) && trim($product) !== '') {
                return trim($product);
            }
        }

        return null;
    }

    public function createCheckoutSession(Plan $plan, User $user, Enrollment $enrollment, ?string $preferredMethod = null): array
    {
        $returnUrl = route('payment.success', ['enrollment' => $enrollment->id]);

        $productId = $this->productIdFor($plan);

        if ($productId === null) {
            throw new DodoException('Ce forfait n’est pas associé à un produit Dodo Payments.');
        }

        $allowedMethods = self::PAYMENT_METHOD_TYPES;
        $regional = null;
        if (is_string($preferredMethod) && in_array($preferredMethod, self::PAYMENT_METHOD_TYPES, true)) {
            $allowedMethods = in_array($preferredMethod, ['credit', 'debit'], true)
                ? ['credit', 'debit']
                : array_values(array_unique([$preferredMethod, 'credit', 'debit']));
            $regional = self::REGIONAL_BILLING[$preferredMethod] ?? null;
        }

        $featureFlags = [
            'redirect_immediately' => true,
            'allow_currency_selection' => $regional === null,
        ];
        $payload = [
            'product_cart' => [[
                'product_id' => $productId,
                'quantity' => 1,
            ]],
            'customer' => [
                'email' => $user->email,
                'name' => $user->name,
            ],
            'allowed_payment_method_types' => $allowedMethods,
            'return_url' => $returnUrl,
            'cancel_url' => route('payment.cancel'),
            'metadata' => [
                'user_id' => (string) $user->id,
                'plan_id' => (string) $plan->id,
                'enrollment_id' => (string) $enrollment->id,
            ],
            'customization' => [
                'theme' => 'light',
                'force_language' => 'fr',
            ],
            'feature_flags' => $featureFlags,
        ];

        if ($regional !== null) {
            $payload['billing_address'] = ['country' => $regional['country']];
            if (isset($regional['currency'])) {
                $payload['billing_currency'] = $regional['currency'];
            }
            $payload['feature_flags']['allow_customer_editing_country'] = false;
        }

        return $this->request('POST', '/checkouts', $payload);
    }

    public function retrieveCheckoutSession(string $id): array
    {
        return $this->request('GET', '/checkouts/'.rawurlencode($id));
    }

    public function retrievePayment(string $id): array
    {
        return $this->request('GET', '/payments/'.rawurlencode($id));
    }

    public function verifyWebhookSignature(
        string $payload,
        ?string $webhookId,
        ?string $timestamp,
        ?string $signatures,
        int $tolerance = 300,
    ): bool {
        if (! $this->webhookConfigured() || ! is_string($webhookId) || $webhookId === ''
            || ! is_string($timestamp) || ! ctype_digit($timestamp)
            || ! is_string($signatures) || trim($signatures) === '') {
            return false;
        }

        if (abs(time() - (int) $timestamp) > $tolerance) {
            return false;
        }

        $secret = trim((string) $this->webhookKey);
        if (str_starts_with($secret, 'whsec_')) {
            $decoded = base64_decode(substr($secret, 6), true);
            if ($decoded === false || $decoded === '') {
                return false;
            }
            $secret = $decoded;
        }

        $expected = base64_encode(hash_hmac('sha256', $webhookId.'.'.$timestamp.'.'.$payload, $secret, true));

        foreach (preg_split('/\s+/', trim($signatures)) ?: [] as $candidate) {
            [$version, $signature] = array_pad(explode(',', trim($candidate), 2), 2, null);

            if ($version === 'v1' && is_string($signature) && $signature !== '' && hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    private function request(string $method, string $path, array $payload = []): array
    {
        if (! $this->isConfigured()) {
            throw new DodoException('Le paiement Dodo Payments n’est pas configuré.');
        }

        $handle = curl_init($this->apiBaseUrl().$path);

        if ($handle === false) {
            throw new DodoException('Impossible d’initialiser la connexion Dodo Payments.');
        }

        $headers = [
            'Authorization: Bearer '.$this->apiKey,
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
            curl_setopt($handle, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            curl_setopt($handle, CURLOPT_HTTPHEADER, [...$headers, 'Content-Type: application/json']);
        }

        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($body === false) {
            throw new DodoException('Impossible de joindre Dodo Payments : '.$error);
        }

        $decoded = json_decode($body, true);

        if ($status >= 400) {
            $message = is_array($decoded) ? ($decoded['message'] ?? $decoded['error'] ?? null) : null;
            throw new DodoException(is_string($message) ? $message : 'Erreur Dodo Payments ('.$status.').');
        }

        if (! is_array($decoded)) {
            throw new DodoException('Réponse Dodo Payments invalide.');
        }

        return $decoded;
    }

    private function apiBaseUrl(): string
    {
        if (is_string($this->baseUrl) && trim($this->baseUrl) !== '') {
            return rtrim(trim($this->baseUrl), '/');
        }

        return $this->paymentMode() === 'test'
            ? 'https://test.dodopayments.com'
            : 'https://live.dodopayments.com';
    }
}
