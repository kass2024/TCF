<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\StripeEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_webhook_with_an_invalid_signature_is_rejected(): void
    {
        $this->call('POST', '/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => 't='.time().',v1=deadbeef',
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['id' => 'evt_bad', 'type' => 'checkout.session.completed']))->assertStatus(400);

        $this->assertSame(0, StripeEvent::count());
    }

    public function test_a_paid_checkout_session_activates_the_pending_enrollment(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['duration_days' => 30]);
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
            'stripe_checkout_session_id' => 'cs_test_123',
        ]);

        $this->sendEvent('evt_paid_1', 'checkout.session.completed', [
            'id' => 'cs_test_123',
            'payment_status' => 'paid',
            'amount_total' => $plan->price_cents,
            'currency' => $plan->currency,
            'payment_intent' => 'pi_test_123',
            'customer' => 'cus_test_123',
            'metadata' => ['user_id' => (string) $user->id, 'plan_id' => (string) $plan->id],
        ])->assertOk();

        $enrollment->refresh();

        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->status);
        $this->assertSame('paid', $enrollment->payment_status);
        $this->assertSame('pi_test_123', $enrollment->stripe_payment_intent_id);
        $this->assertSame('cus_test_123', $enrollment->stripe_customer_id);
        $this->assertNotNull($enrollment->starts_at);
        $this->assertTrue($enrollment->expires_at->isFuture());
        $this->assertNotNull(StripeEvent::firstWhere('stripe_event_id', 'evt_paid_1')?->processed_at);
    }

    public function test_a_duplicate_event_is_ignored(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan();
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'stripe_checkout_session_id' => 'cs_test_dup',
        ]);

        $object = [
            'id' => 'cs_test_dup',
            'payment_status' => 'paid',
            'amount_total' => $plan->price_cents,
            'currency' => $plan->currency,
            'metadata' => ['user_id' => (string) $user->id, 'plan_id' => (string) $plan->id],
        ];

        $this->sendEvent('evt_dup', 'checkout.session.completed', $object)->assertOk();
        $this->sendEvent('evt_dup', 'checkout.session.completed', $object)
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $this->assertSame(1, StripeEvent::count());
        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->fresh()->status);
    }

    public function test_an_expired_checkout_cancels_the_pending_enrollment(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan();
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'stripe_checkout_session_id' => 'cs_test_expired',
        ]);

        $this->sendEvent('evt_expired', 'checkout.session.expired', [
            'id' => 'cs_test_expired',
        ])->assertOk();

        $this->assertSame(Enrollment::STATUS_CANCELLED, $enrollment->fresh()->status);
    }

    public function test_a_refund_marks_the_enrollment_as_refunded(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan();
        $enrollment = $this->enroll($user, $plan, [
            'stripe_payment_intent_id' => 'pi_refund',
        ]);

        $this->sendEvent('evt_refund', 'charge.refunded', [
            'payment_intent' => 'pi_refund',
            'amount_refunded' => $enrollment->amount_cents,
            'currency' => $enrollment->currency,
        ])->assertOk();

        $this->assertSame(Enrollment::STATUS_REFUNDED, $enrollment->fresh()->status);
    }

    private function sendEvent(string $id, string $type, array $object)
    {
        $payload = json_encode([
            'id' => $id,
            'type' => $type,
            'data' => ['object' => $object],
        ]);

        $timestamp = time();
        $secret = config('services.stripe.webhook_secret');
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        return $this->call('POST', '/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }
}
