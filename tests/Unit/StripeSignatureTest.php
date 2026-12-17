<?php

namespace Tests\Unit;

use App\Services\Stripe\StripeClient;
use Tests\TestCase;

class StripeSignatureTest extends TestCase
{
    private const SECRET = 'whsec_test_secret';

    public function test_a_valid_signature_is_accepted(): void
    {
        $client = new StripeClient(null, self::SECRET);
        $payload = '{"id":"evt_1","type":"checkout.session.completed"}';
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, self::SECRET);

        $this->assertTrue($client->verifyWebhookSignature($payload, "t={$timestamp},v1={$signature}"));
    }

    public function test_a_tampered_payload_is_rejected(): void
    {
        $client = new StripeClient(null, self::SECRET);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.{"id":"evt_1"}', self::SECRET);

        $this->assertFalse($client->verifyWebhookSignature('{"id":"evt_2"}', "t={$timestamp},v1={$signature}"));
    }

    public function test_an_old_timestamp_is_rejected(): void
    {
        $client = new StripeClient(null, self::SECRET);
        $payload = '{"id":"evt_1"}';
        $timestamp = time() - 900;
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, self::SECRET);

        $this->assertFalse($client->verifyWebhookSignature($payload, "t={$timestamp},v1={$signature}"));
    }

    public function test_a_missing_secret_rejects_every_signature(): void
    {
        $client = new StripeClient(null, null);

        $this->assertFalse($client->verifyWebhookSignature('{"id":"evt_1"}', 't='.time().',v1=abc'));
    }
}
