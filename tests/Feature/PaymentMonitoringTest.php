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

        $this->actingAs($admin)->get('/admin/paiements/transactions?provider=mopay')
            ->assertOk()->assertSee('Candidate MoPay')->assertSee('30 000 RWF')->assertDontSee('Other Stripe Candidate');
        $this->get('/admin/tests?payment='.$payment->id)
            ->assertOk()->assertSee('Candidate MoPay')->assertSee('100 %');
        $this->actingAs($candidate)->get('/admin/tests')->assertForbidden();
    }

    public function test_admin_payments_dashboard_renders_analytics_per_currency(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = $this->makePlan(['name' => 'Formation Premium', 'price_cents' => 47999]);
        $this->enroll(User::factory()->create(['name' => 'Client CAD']), $plan, [
            'payment_provider' => 'dodo',
            'payment_status' => 'paid',
            'payment_mode' => 'live',
            'payment_currency' => 'cad',
            'payment_amount_minor' => 47999,
            'paid_at' => now(),
        ]);
        $this->enroll(User::factory()->create(['name' => 'Client RWF']), $plan, [
            'payment_provider' => 'mopay',
            'payment_status' => 'pending',
            'payment_mode' => 'live',
            'payment_currency' => 'rwf',
            'payment_amount_minor' => 30000,
            'paid_at' => null,
        ]);
        $this->enroll(User::factory()->create(['name' => 'Client RWF Paid']), $plan, [
            'payment_provider' => 'mopay',
            'payment_status' => 'paid',
            'payment_mode' => 'live',
            'payment_currency' => 'rwf',
            'payment_amount_minor' => 30000,
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.payments'))
            ->assertOk()
            ->assertSee('Évolution des encaissements')
            ->assertSee('Prestataires')
            ->assertSee('Statuts des paiements')
            ->assertSee('Ventes par forfait')
            ->assertSee('Formation Premium')
            ->assertSee('479,99 CAD')
            ->assertSee('30 000 RWF')
            ->assertSee('2 devises')
            ->assertSee('Meilleurs clients')
            ->assertSee('Dernières transactions')
            ->assertSee(route('admin.promos.index'), false);

        $this->get(route('admin.payments', ['currency' => 'rwf']))
            ->assertOk()
            ->assertSee('30 000 RWF')
            ->assertSee('Client RWF');

        $this->get(route('admin.payments.transactions'))->assertOk()->assertSee('Transactions');
        $this->get(route('admin.promos.index'))->assertOk()->assertSee('Générer un code promo');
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
            'https://mopay.example.test/token' => Http::response(['access_token' => 'test-token', 'expires_in' => 3600]),
            'https://mopay.example.test/api/v1/payment' => Http::response(['status' => 'pending']),
            'https://mopay.example.test/api/v1/momo/transfer' => fn (Request $request) => Http::response([
                'Amount' => $request['amount'] - 100, 'Charges' => 100, 'momoRef' => 'refund', 'status' => 200,
                'statusDesc' => 'SUCCESSFUL', 'transactionId' => $request['transactionId'],
            ]),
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
            && $request['transfers'] === []);

        PaymentSetting::findOrFail(PaymentSetting::CURRENT)->update(['mopay_receiver' => '250788000222']);
        $this->post(route('mopay.start', $plan->slug), $form)->assertRedirect(route('mopay.payment', $payment));
        $this->assertCount(1, Http::recorded(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://mopay.example.test/api/v1/payment'));
        $this->assertSame('250788000111', $payment->fresh()->metadata['mopay_receiver']);
        $this->post(route('mopay.refresh', $payment))->assertRedirect();
        $this->assertSame('paid', $payment->fresh()->payment_status);
        $this->assertTrue($payment->fresh()->isCurrentlyActive());
        $this->assertSame('paid', $payment->fresh()->metadata['mopay_transfer_status']);
        $this->assertSame(29990, $payment->fresh()->metadata['mopay_transfer_amount']);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://mopay.example.test/api/v1/momo/transfer'
            && $request['account_no'] === '250788000111'
            && $request['amount'] === 29990
            && $request['currency'] === 'RWF');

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
            'https://mopay.example.test/token' => Http::response(['access_token' => 'test-token', 'expires_in' => 3600]),
            'https://mopay.example.test/api/v1/payment' => Http::response(['status' => 'pending']),
            'https://mopay.example.test/api/v1/momo/transfer' => fn (Request $request) => Http::response([
                'Amount' => $request['amount'] - 100, 'Charges' => 100, 'momoRef' => 'upgrade', 'status' => 200,
                'statusDesc' => 'SUCCESSFUL', 'transactionId' => $request['transactionId'],
            ]),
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
            ->assertSee('recevoir une nouvelle demande sur votre téléphone')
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

    public function test_repeating_a_pending_mopay_checkout_sends_the_approval_request_again(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        PaymentSetting::create(['id' => PaymentSetting::CURRENT, 'mopay_receiver' => '250788000111']);
        Http::preventStrayRequests();
        Http::fake([
            'https://open.er-api.com/v6/latest/CAD' => Http::response([
                'result' => 'success', 'base_code' => 'CAD', 'time_last_update_unix' => now()->timestamp,
                'rates' => ['RWF' => 1000],
            ]),
            'https://mopay.example.test/token' => Http::response(['access_token' => 'test-token', 'expires_in' => 3600]),
            'https://mopay.example.test/api/v1/payment' => Http::response(['status' => 'pending']),
            'https://mopay.example.test/api/v1/momo/transactionstatus/*' => Http::response([
                'data' => ['transactionStatus' => 'pending', 'amount' => 29990, 'currency' => 'RWF'],
            ]),
        ]);

        $student = User::factory()->create();
        $plan = $this->makePlan();
        $form = ['phone' => '0781234567', 'quote_rwf' => 29990];

        $this->actingAs($student)->post(route('mopay.start', $plan->slug), $form)->assertRedirect();
        $payment = Enrollment::sole();
        $reference = $payment->provider_reference;

        $paymentRequests = fn () => Http::recorded(fn (Request $request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/api/v1/payment'));

        $this->post(route('mopay.start', $plan->slug), $form)->assertRedirect(route('mopay.payment', $payment));
        $this->assertCount(1, $paymentRequests(), 'An immediate repeat must not send a second prompt.');

        $this->travel(2)->minutes();
        $this->post(route('mopay.start', $plan->slug), ['phone' => '0787654321', 'quote_rwf' => 29990])
            ->assertRedirect(route('mopay.payment', $payment));

        $this->assertCount(2, $paymentRequests());
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/api/v1/payment')
            && $request['transactionId'] === $reference
            && $request['account_no'] === '250787654321');
        $this->assertSame(1, Enrollment::count());
        $this->assertSame('pending', $payment->fresh()->payment_status);
    }

    public function test_duplicate_mopay_reference_is_replaced_and_the_approval_request_is_sent(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        PaymentSetting::create(['id' => PaymentSetting::CURRENT, 'mopay_receiver' => '250788000111']);
        Http::preventStrayRequests();

        $attempts = 0;
        Http::fake([
            'https://open.er-api.com/v6/latest/CAD' => Http::response([
                'result' => 'success', 'base_code' => 'CAD', 'time_last_update_unix' => now()->timestamp,
                'rates' => ['RWF' => 1000],
            ]),
            'https://mopay.example.test/token' => Http::response(['access_token' => 'test-token', 'expires_in' => 3600]),
            'https://mopay.example.test/api/v1/payment' => function () use (&$attempts) {
                $attempts++;

                return $attempts === 2
                    ? Http::response(['message' => 'Transaction id already exists'], 400)
                    : Http::response(['status' => 'pending']);
            },
            'https://mopay.example.test/api/v1/momo/transactionstatus/*' => Http::response([
                'data' => ['transactionStatus' => 'pending', 'amount' => 29990, 'currency' => 'RWF'],
            ]),
        ]);

        $student = User::factory()->create();
        $plan = $this->makePlan();
        $this->actingAs($student)->post(route('mopay.start', $plan->slug), ['phone' => '0781234567', 'quote_rwf' => 29990]);
        $payment = Enrollment::sole();
        $original = $payment->provider_reference;

        $this->travel(2)->minutes();
        $this->post(route('mopay.start', $plan->slug), ['phone' => '0781234567', 'quote_rwf' => 29990])
            ->assertRedirect(route('mopay.payment', $payment));

        $payment->refresh();
        $this->assertSame(3, $attempts);
        $this->assertNotSame($original, $payment->provider_reference);
        $this->assertSame([$original], $payment->metadata['mopay_previous_references']);
        $this->assertSame('pending', $payment->payment_status);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/api/v1/payment')
            && $request['transactionId'] === $payment->provider_reference
            && $request['transfers'] === []);
    }

    public function test_rejected_mopay_request_does_not_stay_waiting_for_a_phone_approval(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        PaymentSetting::create(['id' => PaymentSetting::CURRENT, 'mopay_receiver' => '250788000111']);
        Http::preventStrayRequests();
        Http::fake([
            'https://open.er-api.com/v6/latest/CAD' => Http::response([
                'result' => 'success', 'base_code' => 'CAD', 'time_last_update_unix' => now()->timestamp,
                'rates' => ['RWF' => 1000],
            ]),
            'https://mopay.example.test/token' => Http::response(['access_token' => 'test-token', 'expires_in' => 3600]),
            'https://mopay.example.test/api/v1/payment' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        $student = User::factory()->create();
        $plan = $this->makePlan();
        $this->actingAs($student)->post(route('mopay.start', $plan->slug), ['phone' => '0781234567', 'quote_rwf' => 29990])
            ->assertRedirect();

        $payment = Enrollment::sole();
        $this->assertSame('failed', $payment->payment_status);
        $this->get(route('mopay.payment', $payment))
            ->assertOk()
            ->assertDontSee('Votre paiement est en cours')
            ->assertDontSee('data-payment-wait', false);
    }

    public function test_payment_approved_on_an_earlier_mopay_reference_still_opens_access(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'https://mopay.example.test/api/v1/momo/transactionstatus/TCF_NEW' => Http::response([
                'data' => ['transactionStatus' => 'pending', 'amount' => 29990, 'currency' => 'RWF'],
            ]),
            'https://mopay.example.test/api/v1/momo/transactionstatus/TCF_OLD' => Http::response([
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
            'provider_reference' => 'TCF_NEW',
            'metadata' => ['mopay_previous_references' => ['TCF_OLD']],
            'paid_at' => null,
        ]);

        $this->actingAs($student)->postJson(route('mopay.status', $payment))
            ->assertOk()
            ->assertExactJson(['status' => 'paid']);
        $this->assertTrue($payment->fresh()->isCurrentlyActive());
    }

    public function test_mopay_checkout_is_hidden_and_rejected_outside_rwanda(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        PaymentSetting::create(['id' => PaymentSetting::CURRENT, 'mopay_receiver' => '250788000111']);
        \Illuminate\Support\Facades\Cache::forget('visitor-geo:'.sha1('8.8.8.8'));
        Http::fake([
            'https://ipwho.is/8.8.8.8' => Http::response([
                'success' => true,
                'country_code' => 'CA',
                'country' => 'Canada',
            ]),
        ]);

        $plan = $this->makePlan();
        $student = User::factory()->create();

        $this->actingAs($student)
            ->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->get(route('forfait', $plan->slug))
            ->assertOk()
            ->assertDontSee('id="mopay-method"', false)
            ->assertDontSee(route('mopay.start', $plan->slug), false);

        $this->actingAs($student)
            ->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->post(route('mopay.start', $plan->slug), ['phone' => '0781234567', 'quote_rwf' => 29990])
            ->assertSessionHasErrors('mopay');
    }

    public function test_mopay_status_accepts_net_amount_plus_charges_and_pays_the_receiver(): void
    {
        config(['services.mopay.base_url' => 'https://mopay.example.test', 'services.mopay.auth_key' => 'fake-test-key']);
        Http::preventStrayRequests();
        Http::fake([
            'https://mopay.example.test/api/v1/momo/transactionstatus/TCF_SPLIT' => Http::response([
                'amount' => 1009,
                'charges' => 32,
                'currency' => 'RWF',
                'status' => 200,
                'statusDesc' => 'SUCCESSFUL',
                'transactionId' => 'TCF_SPLIT',
                'transactionType' => 'DEBIT',
            ]),
            'https://mopay.example.test/api/v1/momo/transfer' => fn (Request $request) => Http::response([
                'Amount' => 909,
                'Charges' => 100,
                'momoRef' => 'transfer-ref',
                'status' => 200,
                'statusDesc' => 'SUCCESSFUL',
                'transactionId' => $request['transactionId'],
            ]),
        ]);

        $student = User::factory()->create();
        $payment = $this->enroll($student, $this->makePlan(), [
            'status' => Enrollment::STATUS_PENDING,
            'payment_provider' => 'mopay',
            'payment_status' => 'pending',
            'payment_currency' => 'rwf',
            'payment_amount_minor' => 1041,
            'provider_reference' => 'TCF_SPLIT',
            'metadata' => ['mopay_receiver' => '250780699435'],
            'paid_at' => null,
        ]);

        $this->actingAs($student)->postJson(route('mopay.status', $payment))
            ->assertOk()
            ->assertExactJson(['status' => 'paid']);

        $payment->refresh();
        $this->assertSame('paid', $payment->payment_status);
        $this->assertSame(1009, $payment->metadata['mopay_transfer_amount']);
        $this->assertSame('paid', $payment->metadata['mopay_transfer_status']);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://mopay.example.test/api/v1/momo/transfer'
            && $request['account_no'] === '250780699435'
            && $request['amount'] === 1009
            && $request['currency'] === 'RWF'
            && $request['message'] === 'TCF Canada');
    }
}
