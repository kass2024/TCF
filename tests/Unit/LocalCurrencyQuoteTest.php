<?php

namespace Tests\Unit;

use App\Models\Plan;
use App\Services\Payments\LocalCurrencyQuote;
use App\Support\CountryCurrency;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocalCurrencyQuoteTest extends TestCase
{
    public function test_kenya_price_is_shown_in_shillings_beside_cad(): void
    {
        Http::fake([
            'https://open.er-api.com/v6/latest/CAD' => Http::response([
                'result' => 'success',
                'base_code' => 'CAD',
                'time_last_update_unix' => now()->timestamp,
                'rates' => ['KES' => 100],
            ]),
        ]);

        $plan = new Plan(['price_cents' => 12000, 'currency' => 'cad']);
        $quote = app(LocalCurrencyQuote::class)->forPlan($plan, 'KE');

        $this->assertSame('KES', CountryCurrency::forCountry('KE'));
        $this->assertNull(app(LocalCurrencyQuote::class)->forPlan($plan, 'CA'));
        $this->assertSame('KES', $quote['currency']);
        $this->assertSame(1200000, $quote['amount']);
        $this->assertSame('12 000,0 KES', $quote['label']);
    }
}
