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
        $this->assertContains('Cash App Pay', $us['primary']);
        $this->assertContains('ACH Direct Debit', $us['primary']);
        $this->assertNotContains('Cash App Pay', $us['others']);

        $canada = CheckoutPaymentMethods::forGeo(['country_code' => 'CA', 'country' => 'Canada']);
        $this->assertSame('Canada', $canada['label']);
        $this->assertContains('Interac', $canada['primary']);
        $this->assertNotContains('Cash App Pay', $canada['primary']);

        $nigeria = CheckoutPaymentMethods::forGeo(['country_code' => 'NG', 'country' => 'Nigeria']);
        $this->assertSame('Nigeria · Afrique', $nigeria['label']);
        $this->assertContains('Mobile Money (MoMo)', $nigeria['primary']);

        $rwanda = CheckoutPaymentMethods::forGeo(['country_code' => 'RW', 'country' => 'Rwanda']);
        $this->assertSame('Rwanda', $rwanda['label']);
        $this->assertContains('Mobile Money (MoMo)', $rwanda['primary']);
    }
}
