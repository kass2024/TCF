<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\PaymentSetting;
use App\Models\User;
use App\Services\Payments\MopayClient;
use App\Services\Stripe\StripeClient;
use App\Services\EnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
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

    public function test_a_paid_essential_plan_opens_the_bank_and_tracks_its_attempts(): void
    {
        $candidate = User::factory()->create();
        $test = $this->makeTest();
        $plan = $this->makePlan(['slug' => 'essentiel', 'group_key' => 'formations']);
        $access = $this->enroll($candidate, $plan, ['payment_provider' => 'stripe', 'payment_status' => 'paid', 'paid_at' => now()]);

        $this->actingAs($candidate)->get(route('dashboard'))->assertOk()
            ->assertSee('Commencer')->assertDontSee('Forfait requis')->assertDontSee('Payer avec Stripe');
        $this->get(route('tests.show', $test->slug))->assertOk();
        $this->postJson(route('api.attempts.store', $test))->assertCreated();
        $this->assertDatabaseHas('attempts', ['user_id' => $candidate->id, 'test_id' => $test->id, 'enrollment_id' => $access->id]);
    }

    public function test_dashboard_recovers_a_paid_session_whose_webhook_has_not_arrived(): void
    {
        $candidate = User::factory()->create();
        $plan = $this->makePlan(['slug' => 'essentiel', 'group_key' => 'formations']);
        $this->makeTest();
        $payment = app(EnrollmentService::class)->startPending($candidate, $plan);
        $payment->update(['stripe_checkout_session_id' => 'cs_test_dashboard_recovery']);
        $this->app->instance(StripeClient::class, new class($plan->price_cents) extends StripeClient
        {
            public function __construct(private int $amount) {}

            public function isConfigured(): bool
            {
                return true;
            }

            public function retrieveCheckoutSession(string $id): array
            {
                return ['id' => $id, 'payment_status' => 'paid', 'amount_total' => $this->amount, 'currency' => 'cad'];
            }
        });

        $this->actingAs($candidate)->get(route('dashboard'))->assertOk()
            ->assertSee('Commencer')->assertDontSee('Payer avec Stripe');
        $this->assertSame('paid', $payment->fresh()->payment_status);
        $this->assertTrue($payment->fresh()->isCurrentlyActive());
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

    public function test_mopay_checkout_requires_a_receiving_number(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        Http::preventStrayRequests();
        Http::fake();
        $plan = $this->makePlan();

        $this->actingAs(User::factory()->create())->get(route('forfait', $plan->slug))->assertOk()
            ->assertSee(route('checkout', $plan->slug), false)
            ->assertSee('Le paiement Mobile Money est temporairement indisponible.')
            ->assertDontSee('WhatsApp')
            ->assertDontSee('id="mopay-phone"', false);
        $this->post(route('mopay.start', $plan->slug), ['phone' => '0781234567', 'quote_rwf' => 29990])
            ->assertSessionHasErrors('mopay');

        Http::assertNothingSent();
        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_mopay_rejects_an_unauthorized_receiving_wallet(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'https://mopay.example.test/api/v1/payment' => Http::response(['message' => 'TARGET_AUTHORIZATION'], 403),
        ]);
        $payment = $this->enroll(User::factory()->create(), null, [
            'payment_provider' => 'mopay',
            'payment_amount_minor' => 29990,
            'provider_reference' => 'TCF_MOPAY_WALLET_TEST',
            'metadata' => ['mopay_receiver' => '250788000111'],
        ]);

        $this->assertSame('failed', app(MopayClient::class)->start($payment, '250781234567'));
        Http::assertSentCount(1);
    }

    public function test_mopay_converts_server_side_and_waits_for_authoritative_confirmation(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        PaymentSetting::create(['id' => PaymentSetting::CURRENT, 'mopay_receiver' => '250788000111']);
        Http::preventStrayRequests();
        Http::fake([
            'https://open.er-api.com/v6/latest/CAD' => Http::response([
                'result' => 'success', 'base_code' => 'CAD', 'time_last_update_unix' => now()->timestamp,
                'rates' => ['RWF' => 1000],
            ]),
            'https://mopay.example.test/api/v1/payment' => Http::response(['status' => 'pending']),
            'https://mopay.example.test/api/v1/momo/transactionstatus/*' => Http::response([
                'data' => ['transactionStatus' => 'successful', 'amount' => 29990, 'currency' => 'RWF'],
            ]),
        ]);

        $candidate = User::factory()->create();
        $plan = $this->makePlan();
        $this->actingAs($candidate)->post(route('mopay.start', $plan->slug), ['phone' => '0781234567', 'quote_rwf' => 1])
            ->assertSessionHasErrors('mopay');
        $this->assertSame(0, Enrollment::count());

        $this->get(route('dashboard'))->assertOk()->assertSee('Choisir un mode de paiement');
        $this->get(route('forfait', $plan->slug))->assertOk()
            ->assertSee(route('checkout', $plan->slug), false)
            ->assertSee(route('mopay.start', $plan->slug), false)->assertSee('id="mopay-phone"', false);

        $form = ['phone' => '0781234567', 'quote_rwf' => 29990, 'mopay_receiver' => '250789000333'];
        $this->post(route('mopay.start', $plan->slug), $form)->assertRedirect();
        $payment = Enrollment::sole();
        $this->assertSame('pending', $payment->payment_status);
        $this->assertSame(29990, $payment->payment_amount_minor);
        $this->assertFalse($payment->isCurrentlyActive());
        $this->assertSame('250788000111', $payment->metadata['mopay_receiver']);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://mopay.example.test/api/v1/payment'
            && $request['account_no'] === '250781234567'
            && $request['amount'] === 29990
            && $request['transfers'][0]['account_no'] === '250788000111'
            && $request['transfers'][0]['amount'] === 29990
            && $request['transfers'][0]['currency'] === 'RWF'
            && $request['transfers'][0]['transactionId'] === $payment->provider_reference.'_T1');

        PaymentSetting::findOrFail(PaymentSetting::CURRENT)->update(['mopay_receiver' => '250788000222']);
        $this->post(route('mopay.start', $plan->slug), $form)->assertRedirect(route('mopay.payment', $payment));
        $this->assertCount(1, Http::recorded(fn (Request $request) => $request->method() === 'POST'));
        $this->assertSame('250788000111', $payment->fresh()->metadata['mopay_receiver']);
        $this->post(route('mopay.refresh', $payment))->assertRedirect();
        $this->assertSame('paid', $payment->fresh()->payment_status);
        $this->assertTrue($payment->fresh()->isCurrentlyActive());

        config(['services.mopay.base_url' => 'http://mopay.example.test']);
        $this->assertTrue(app(MopayClient::class)->configured());

        config(['services.mopay.base_url' => 'http://user:pass@mopay.example.test']);
        $this->assertFalse(app(MopayClient::class)->configured());
    }

    public function test_mopay_can_upgrade_an_active_plan_and_confirm_it_from_member_billing(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        PaymentSetting::create(['id' => PaymentSetting::CURRENT, 'mopay_receiver' => '250788000111']);
        Http::preventStrayRequests();
        Http::fake([
            'https://open.er-api.com/v6/latest/CAD' => Http::response([
                'result' => 'success', 'base_code' => 'CAD', 'time_last_update_unix' => now()->timestamp,
                'rates' => ['RWF' => 1000],
            ]),
            'https://mopay.example.test/api/v1/payment' => Http::response(['status' => 'pending']),
            'https://mopay.example.test/api/v1/momo/transactionstatus/*' => Http::response([
                'data' => ['transactionStatus' => 'successful', 'amount' => 49990, 'currency' => 'RWF'],
            ]),
        ]);

        $student = User::factory()->create();
        $current = $this->enroll($student, $this->makePlan(['name' => 'Essentiel']), [
            'payment_provider' => 'stripe', 'payment_status' => 'paid',
        ]);
        $upgrade = $this->makePlan(['name' => 'Premium', 'price_cents' => 4999]);

        $this->actingAs($student)->post(route('mopay.start', $upgrade->slug), [
            'phone' => '0781234567', 'quote_rwf' => 49990,
        ])->assertRedirect();

        $payment = $student->enrollments()->where('plan_id', $upgrade->id)->sole();
        $this->assertSame($current->id, $payment->upgrade_from_id);
        $this->assertSame('pending', $payment->payment_status);
        $this->assertSame($current->id, $student->activeEnrollment()->id);
        $this->post(route('member.payments.refresh', $payment))->assertRedirect(route('member.billing'));
        $this->assertSame($payment->id, $student->activeEnrollment()->id);
        $this->get(route('member.billing'))->assertOk()->assertSee('49 990 RWF')
            ->assertSee('Mise à niveau depuis Essentiel');
    }

    public function test_mopay_waiting_page_shows_progress_and_checks_status_automatically(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'https://mopay.example.test/api/v1/momo/transactionstatus/*' => Http::response([
                'data' => ['transactionStatus' => 'pending', 'amount' => 29990, 'currency' => 'RWF'],
            ]),
        ]);

        $student = User::factory()->create();
        $payment = $this->enroll($student, $this->makePlan(), [
            'status' => Enrollment::STATUS_PENDING,
            'payment_provider' => 'mopay',
            'payment_status' => 'pending',
            'payment_currency' => 'rwf',
            'payment_amount_minor' => 29990,
            'provider_reference' => 'TCF_MOPAY_WAIT',
            'paid_at' => null,
        ]);

        $this->actingAs($student)->get(route('mopay.payment', $payment))
            ->assertOk()
            ->assertSee('Votre paiement est en cours')
            ->assertSee('data-payment-wait', false)
            ->assertSee('role="progressbar"', false)
            ->assertSee('Nous attendons la confirmation de votre paiement')
            ->assertSee(route('mopay.status', $payment), false);

        $this->postJson(route('mopay.status', $payment))
            ->assertOk()
            ->assertExactJson(['status' => 'pending']);
        $this->assertSame('pending', $payment->fresh()->payment_status);

        $this->actingAs(User::factory()->create())
            ->postJson(route('mopay.status', $payment))
            ->assertNotFound();
    }

    public function test_mopay_status_check_reports_refusal_and_page_closes_the_waiting_state(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'https://mopay.example.test/api/v1/momo/transactionstatus/*' => Http::response([
                'data' => ['transactionStatus' => 'failed', 'amount' => 29990, 'currency' => 'RWF'],
            ]),
        ]);

        $student = User::factory()->create();
        $plan = $this->makePlan();
        $payment = $this->enroll($student, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'payment_provider' => 'mopay',
            'payment_status' => 'pending',
            'payment_currency' => 'rwf',
            'payment_amount_minor' => 29990,
            'provider_reference' => 'TCF_MOPAY_REFUSED',
            'paid_at' => null,
        ]);

        $this->actingAs($student)->postJson(route('mopay.status', $payment))
            ->assertOk()
            ->assertExactJson(['status' => 'failed']);

        $this->assertSame('failed', $payment->fresh()->payment_status);
        $this->get(route('mopay.payment', $payment))
            ->assertOk()
            ->assertSee('Le paiement a été refusé')
            ->assertSee('L’attente est terminée')
            ->assertDontSee('data-payment-wait', false)
            ->assertDontSee('Votre paiement est en cours')
            ->assertSee(route('forfait', $plan->slug), false);
    }

    public function test_mopay_status_check_reports_a_confirmed_payment(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'https://mopay.example.test/api/v1/momo/transactionstatus/*' => Http::response([
                'data' => ['transactionStatus' => 'successful', 'amount' => 29990, 'currency' => 'RWF'],
            ]),
        ]);

        $student = User::factory()->create();
        $payment = $this->enroll($student, $this->makePlan(), [
            'status' => Enrollment::STATUS_PENDING,
            'payment_provider' => 'mopay',
            'payment_status' => 'pending',
            'payment_currency' => 'rwf',
            'payment_amount_minor' => 29990,
            'provider_reference' => 'TCF_MOPAY_PAID',
            'paid_at' => null,
        ]);

        $this->actingAs($student)->postJson(route('mopay.status', $payment))
            ->assertOk()
            ->assertExactJson(['status' => 'paid']);

        $this->assertSame('paid', $payment->fresh()->payment_status);
        $this->get(route('payment.success', ['payment_id' => 'TCF_MOPAY_PAID']))
            ->assertOk()
            ->assertSee('Votre accès est ouvert');
    }
}
