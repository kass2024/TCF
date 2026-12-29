<?php

namespace App\Services\Payments;

use App\Models\Enrollment;
use App\Models\Plan;
use Illuminate\Support\Facades\Cache;

class CheckoutQuote
{
    public function __construct(private readonly DodoClient $dodo)
    {
    }

    public function forMethods(Plan $plan, array $methods): array
    {
        $quotes = [];
        foreach ($methods as $method) {
            $key = is_array($method) ? (string) ($method['key'] ?? '') : (string) $method;
            if ($key === '') {
                continue;
            }
            $quotes[$key] = $this->forMethod($plan, $key);
        }

        return $quotes;
    }

    public function forMethod(Plan $plan, string $method): array
    {
        $fallbackCurrency = strtoupper((string) $plan->currency);
        $fallback = [
            'amount' => (int) $plan->price_cents,
            'currency' => $fallbackCurrency,
            'label' => Enrollment::formatMoney((int) $plan->price_cents, $fallbackCurrency),
        ];

        if (! $this->dodo->isConfigured() || $this->dodo->productIdFor($plan) === null) {
            return $fallback;
        }

        $cacheKey = 'checkout.quote.cad2.'.$plan->id.'.'.$plan->price_cents.'.'.$fallbackCurrency.'.'.$method;
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && isset($cached['amount'], $cached['currency'], $cached['label'])) {
            return $cached;
        }

        try {
            $preview = $this->dodo->previewCheckout($plan, $method);
        } catch (DodoException) {
            return $fallback;
        }

        $breakup = is_array($preview['current_breakup'] ?? null) ? $preview['current_breakup'] : $preview;
        $amount = $breakup['total_amount'] ?? $breakup['total'] ?? null;
        $currency = strtoupper((string) ($breakup['currency'] ?? $preview['currency'] ?? ''));
        if (! is_numeric($amount) || (int) $amount <= 0 || $currency === '' || $currency !== $fallbackCurrency) {
            return $fallback;
        }

        $quote = [
            'amount' => (int) $amount,
            'currency' => $currency,
            'label' => Enrollment::formatMoney((int) $amount, $currency),
        ];
        Cache::put($cacheKey, $quote, now()->addMinutes(15));

        return $quote;
    }
}
