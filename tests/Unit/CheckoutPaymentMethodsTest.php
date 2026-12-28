<?php

namespace Tests\Unit;

use App\Support\CheckoutPaymentMethods;
use Tests\TestCase;

class CheckoutPaymentMethodsTest extends TestCase
{
    public function test_region_specific_methods_are_listed_first(): void
    {
        $us = CheckoutPaymentMethods::forGeo(['country_code' => 'US', 'country' => 'United States']);
        $this->assertSame('États-Unis', $us['label']);
        $this->assertContains('Cash App Pay', array_column($us['primary'], 'label'));
        $this->assertContains('ACH Direct Debit', array_column($us['primary'], 'label'));
        $this->assertNotContains('Cash App Pay', array_column($us['others'], 'label'));

        $canada = CheckoutPaymentMethods::forGeo(['country_code' => 'CA', 'country' => 'Canada']);
        $this->assertSame('Canada', $canada['label']);
        $this->assertContains('Interac', array_column($canada['primary'], 'label'));
        $this->assertNotContains('Cash App Pay', array_column($canada['primary'], 'label'));

        $nigeria = CheckoutPaymentMethods::forGeo(['country_code' => 'NG', 'country' => 'Nigeria']);
        $this->assertSame('Nigeria · Afrique', $nigeria['label']);
        $this->assertContains('Mobile Money (MoMo)', array_column($nigeria['primary'], 'label'));

        $rwanda = CheckoutPaymentMethods::forGeo(['country_code' => 'RW', 'country' => 'Rwanda']);
        $this->assertSame('Rwanda', $rwanda['label']);
        $this->assertContains('Mobile Money (MoMo)', array_column($rwanda['primary'], 'label'));
        $this->assertSame(count(CheckoutPaymentMethods::all()), count($us['primary']) + count($us['others']));
    }
}
