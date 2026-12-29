<?php

namespace App\Services\Payments;

use App\Models\Plan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RwandanFrancQuote
{
    public function amountFor(Plan $plan): ?int
    {
        if ($plan->currency !== 'cad' || $plan->price_cents <= 0) {
            return null;
        }

        $rate = Cache::get('payments.fx.cad-rwf');
        if (! is_numeric($rate) || $rate <= 0) {
            try {
                $response = Http::acceptJson()->connectTimeout(3)->timeout(5)->get('https://open.er-api.com/v6/latest/CAD');
            } catch (ConnectionException) {
                return null;
            }

            $rate = $response->json('rates.RWF');
            $updated = $response->json('time_last_update_unix');
            if (! $response->successful() || $response->json('result') !== 'success'
                || $response->json('base_code') !== 'CAD' || ! is_numeric($rate) || $rate <= 0
                || ! is_int($updated) || abs(now()->timestamp - $updated) > 172800) {
                return null;
            }

            Cache::put('payments.fx.cad-rwf', (float) $rate, now()->addHour());
        }

        return (int) round($plan->price_cents * (float) $rate / 100);
    }
}
