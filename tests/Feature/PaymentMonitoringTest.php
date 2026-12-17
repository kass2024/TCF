<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\User;
use App\Services\Payments\MopayClient;
use App\Services\EnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_payments_and_follow_linked_attempts(): void
    {
        $admin = User::factory()->admin()->create();
        $candidate = User::factory()->create(['name' => 'Candidate MoPay']);
        $test = $this->makeTest();
        $payment = $this->enroll($candidate, null, [
            'payment_provider' => 'mopay',
            'payment_status' => 'paid',
            'payment_currency' => 'rwf',
            'payment_amount_minor' => 30000,
            'provider_reference' => 'TCF_MOPAY_ADMIN',
            'paid_at' => now(),
        ]);
        $candidate->attempts()->create([
            'enrollment_id' => $payment->id, 'test_id' => $test->id,
            'status' => 'submitted', 'started_at' => now(), 'score' => 1, 'total' => 1,
        ]);
        $this->enroll(User::factory()->create(['name' => 'Other Stripe Candidate']), null, [
            'payment_provider' => 'stripe', 'payment_status' => 'pending',
        ]);

        $this->actingAs($admin)->get('/admin/paiements?provider=mopay')
            ->assertOk()->assertSee('Candidate MoPay')->assertSee('30 000 RWF')->assertDontSee('Other Stripe Candidate');
        $this->get('/admin/tests?payment='.$payment->id)
            ->assertOk()->assertSee('Candidate MoPay')->assertSee('100 %');
        $this->actingAs($candidate)->get('/admin/tests')->assertForbidden();
    }

    public function test_attempt_is_attributed_to_the_compatible_enrollment(): void
    {
        $candidate = User::factory()->create();
        $test = $this->makeTest();
        $incompatiblePlan = $this->makePlan(['slug' => 'silver-plus', 'group_key' => 'simulateur']);
        $this->enroll($candidate, $incompatiblePlan);

        $this->actingAs($candidate)->postJson(route('api.attempts.store', $test))->assertForbidden();

        $access = $this->enroll($candidate);
        $this->postJson(route('api.attempts.store', $test))->assertCreated();
        $this->assertDatabaseHas('attempts', ['user_id' => $candidate->id, 'test_id' => $test->id, 'enrollment_id' => $access->id]);
    }

    public function test_stripe_requires_the_original_amount_and_does_not_reopen_refunded_access(): void
    {
        $plan = $this->makePlan();
        $payment = app(EnrollmentService::class)->startPending(User::factory()->create(), $plan);
        $payment->update(['stripe_checkout_session_id' => 'cs_test_locked']);
        $service = app(EnrollmentService::class);
        $data = [
            'id' => 'cs_test_locked', 'currency' => 'cad', 'payment_intent' => 'pi_test_locked',
            'payment_status' => 'paid', 'amount_total' => $plan->price_cents,
        ];

        $this->assertNull($service->activateFromCheckoutSession([...$data, 'amount_total' => 1]));
        $this->assertSame('pending', $payment->fresh()->payment_status);
        $this->assertSame('paid', $service->activateFromCheckoutSession($data)->payment_status);
        $service->refundByPaymentIntent('pi_test_locked', 100, 'cad');
        $this->assertSame('partially_refunded', $payment->fresh()->payment_status);
        $this->assertTrue($payment->fresh()->isCurrentlyActive());
        $service->refundByPaymentIntent('pi_test_locked', $plan->price_cents, 'cad');
        $service->activateFromCheckoutSession($data);
        $this->assertSame('refunded', $payment->fresh()->payment_status);
        $this->assertFalse($payment->fresh()->isCurrentlyActive());
    }

    public function test_mopay_converts_server_side_and_waits_for_authoritative_confirmation(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        Http::fake([
            'https://open.er-api.com/v6/latest/CAD' => Http::response([
                'result' => 'success', 'base_code' => 'CAD', 'time_last_update_unix' => now()->timestamp,
                'rates' => ['RWF' => 1000],
            ]),
            'https://mopay.example.test/api/v2/momo/debit' => Http::response(['status' => 'pending']),
            'https://mopay.example.test/api/v1/momo/transactionstatus/*' => Http::response([
                'data' => ['transactionStatus' => 'successful', 'amount' => 29990, 'currency' => 'RWF'],
            ]),
        ]);

        $candidate = User::factory()->create();
        $plan = $this->makePlan();
        $this->actingAs($candidate)->post(route('mopay.start', $plan->slug), ['phone' => '0781234567', 'quote_rwf' => 1])
            ->assertSessionHasErrors('mopay');
        $this->assertSame(0, Enrollment::count());

        $this->post(route('mopay.start', $plan->slug), ['phone' => '0781234567', 'quote_rwf' => 29990])->assertRedirect();
        $payment = Enrollment::sole();
        $this->assertSame('pending', $payment->payment_status);
        $this->assertSame(29990, $payment->payment_amount_minor);
        $this->assertFalse($payment->isCurrentlyActive());
        $this->post(route('mopay.refresh', $payment))->assertRedirect();
        $this->assertSame('paid', $payment->fresh()->payment_status);
        $this->assertTrue($payment->fresh()->isCurrentlyActive());

        config(['services.mopay.base_url' => 'http://mopay.example.test']);
        $this->assertFalse(app(MopayClient::class)->configured());
    }
}
