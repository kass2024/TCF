<?php

namespace Tests\Unit;

use App\Services\Payments\DodoClient;
use Tests\TestCase;

class DodoSignatureTest extends TestCase
{
    private const SIGNING_KEY = 'super-secret-dodo-key';

    private function secret(): string
    {
        return 'whsec_'.base64_encode(self::SIGNING_KEY);
    }

    private function signature(string $id, string $timestamp, string $payload): string
    {
        return base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$payload, self::SIGNING_KEY, true));
    }

    public function test_a_valid_signature_is_accepted(): void
    {
        $client = new DodoClient(null, $this->secret());
        $payload = '{"type":"payment.succeeded"}';
        $id = 'msg_1';
        $timestamp = (string) time();

        $signature = 'v1,'.$this->signature($id, $timestamp, $payload);

        $this->assertTrue($client->verifyWebhookSignature($payload, $id, $timestamp, $signature));
    }

    public function test_a_tampered_payload_is_rejected(): void
    {
        $client = new DodoClient(null, $this->secret());
        $id = 'msg_2';
        $timestamp = (string) time();
        $signature = 'v1,'.$this->signature($id, $timestamp, '{"type":"payment.succeeded"}');

        $this->assertFalse($client->verifyWebhookSignature('{"type":"payment.failed"}', $id, $timestamp, $signature));
    }

    public function test_an_old_timestamp_is_rejected(): void
    {
        $client = new DodoClient(null, $this->secret());
        $payload = '{"type":"payment.succeeded"}';
        $id = 'msg_3';
        $timestamp = (string) (time() - 900);
        $signature = 'v1,'.$this->signature($id, $timestamp, $payload);

        $this->assertFalse($client->verifyWebhookSignature($payload, $id, $timestamp, $signature));
    }

    public function test_missing_secret_rejects_every_signature(): void
    {
        $client = new DodoClient(null, null);

        $this->assertFalse($client->verifyWebhookSignature('{"type":"payment.succeeded"}', 'msg_4', (string) time(), 'v1,abc'));
    }

    public function test_any_matching_v1_signature_is_accepted(): void
    {
        $client = new DodoClient(null, $this->secret());
        $payload = '{"type":"payment.succeeded"}';
        $id = 'msg_5';
        $timestamp = (string) time();
        $signatures = 'v1,invalid v1,'.$this->signature($id, $timestamp, $payload);

        $this->assertTrue($client->verifyWebhookSignature($payload, $id, $timestamp, $signatures));
    }
}
