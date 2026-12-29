<?php

namespace App\Services\Payments;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Support\CountryCurrency;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LocalCurrencyQuote
{
    private const ZERO_DECIMAL = ['BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

    private const THREE_DECIMAL = ['BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND'];

    public function forPlan(Plan $plan, ?string $countryCode): ?array
    {
        $currency = CountryCurrency::forCountry($countryCode);
        if ($currency === null || $currency === 'CAD' || strtoupper((string) $plan->currency) !== 'CAD' || $plan->price_cents <= 0) {
            return null;
        }

        $rate = $this->rate($currency);
        if ($rate === null) {
            return null;
        }

        $amount = $this->minorAmount((int) $plan->price_cents, $currency, $rate);

        return [
            'currency' => $currency,
            'amount' => $amount,
            'label' => Enrollment::formatMoney($amount, $currency),
        ];
    }

    private function rate(string $currency): ?float
    {
        $rates = Cache::get('payments.fx.cad-rates');
        if (! is_array($rates)) {
            try {
                $response = Http::acceptJson()->connectTimeout(3)->timeout(5)->get('https://open.er-api.com/v6/latest/CAD');
            } catch (ConnectionException) {
                return null;
            }

            $rates = $response->json('rates');
            $updated = $response->json('time_last_update_unix');
            if (! $response->successful() || $response->json('result') !== 'success'
                || $response->json('base_code') !== 'CAD' || ! is_array($rates)
                || ! is_int($updated) || abs(now()->timestamp - $updated) > 172800) {
                return null;
            }

            Cache::put('payments.fx.cad-rates', $rates, now()->addHour());
        }

        $rate = $rates[$currency] ?? null;

        return is_numeric($rate) && (float) $rate > 0 ? (float) $rate : null;
    }

    private function minorAmount(int $priceCents, string $currency, float $rate): int
    {
        $major = ($priceCents / 100) * $rate;

        if (in_array($currency, self::ZERO_DECIMAL, true)) {
            return (int) round($major);
        }

        if (in_array($currency, self::THREE_DECIMAL, true)) {
            return (int) round($major * 1000);
        }

        return (int) round($major * 100);
    }
}
