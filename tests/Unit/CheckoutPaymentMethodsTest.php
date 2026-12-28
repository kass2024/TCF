<?php

namespace Tests\Unit;

use App\Services\Payments\DodoClient;
use App\Support\CheckoutPaymentMethods;
use Tests\TestCase;

class CheckoutPaymentMethodsTest extends TestCase
{
    public function test_region_specific_methods_are_listed_first(): void
    {
        $us = CheckoutPaymentMethods::forGeo(['country_code' => 'US', 'country' => 'United States']);
        $this->assertSame('États-Unis', $us['label']);
        $this->assertContains('Cash App Pay', array_column($us['primary'], 'label'));
        $this->assertNotContains('Cash App Pay', array_column($us['others'], 'label'));
        $this->assertNotContains('ACH Direct Debit', array_column($us['primary'], 'label'));
        $this->assertNotContains('ACH Direct Debit', array_column($us['others'], 'label'));

        $canada = CheckoutPaymentMethods::forGeo(['country_code' => 'CA', 'country' => 'Canada']);
        $this->assertSame('Canada', $canada['label']);
        $this->assertContains('Amazon Pay', array_column($canada['primary'], 'label'));
        $this->assertNotContains('Cash App Pay', array_column($canada['primary'], 'label'));
        $this->assertNotContains('Interac', array_column($canada['primary'], 'label'));
        $this->assertNotContains('Interac', array_column($canada['others'], 'label'));

        $this->assertCount(5, $us['primary']);
        $this->assertCount(5, $canada['primary']);

        $nigeria = CheckoutPaymentMethods::forGeo(['country_code' => 'NG', 'country' => 'Nigeria']);
        $this->assertSame('Nigeria · Afrique', $nigeria['label']);
        $this->assertCount(5, $nigeria['primary']);
        $this->assertNotContains('Mobile Money (MoMo)', array_column($nigeria['primary'], 'label'));
        $this->assertNotContains('Mobile Money (MoMo)', array_column($nigeria['others'], 'label'));

        $rwanda = CheckoutPaymentMethods::forGeo(['country_code' => 'RW', 'country' => 'Rwanda']);
        $this->assertSame('Rwanda', $rwanda['label']);
        $this->assertCount(5, $rwanda['primary']);
        $this->assertNotContains('Mobile Money (MoMo)', array_column($rwanda['primary'], 'label'));
        $this->assertSame(count(CheckoutPaymentMethods::all()), count($rwanda['primary']) + count($rwanda['others']));
        $this->assertSame(CheckoutPaymentMethods::keys(), DodoClient::PAYMENT_METHOD_TYPES);
        $this->assertNotContains('klarna', CheckoutPaymentMethods::keys());
        $this->assertNotContains('sepa', CheckoutPaymentMethods::keys());
        $this->assertNotContains('stripe_link', CheckoutPaymentMethods::keys());
    }
}
