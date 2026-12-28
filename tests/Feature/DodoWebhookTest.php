<?php

namespace Tests\Feature;

use App\Models\DodoEvent;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\Payments\DodoClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DodoWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SIGNING_KEY = 'test-dodo-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.dodo.api_key' => 'dodo_test_fake.key',
            'services.dodo.webhook_key' => 'whsec_'.base64_encode(self::SIGNING_KEY),
        ]);
        $this->app->forgetInstance(DodoClient::class);
    }

    public function test_a_webhook_with_an_invalid_signature_is_rejected(): void
    {
        $this->call('POST', '/dodo/webhook', [], [], [], [
            'HTTP_WEBHOOK_ID' => 'msg_bad',
            'HTTP_WEBHOOK_TIMESTAMP' => (string) time(),
            'HTTP_WEBHOOK_SIGNATURE' => 'v1,deadbeef',
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['type' => 'payment.succeeded', 'data' => []]))->assertStatus(400);

        $this->assertSame(0, DodoEvent::count());
    }

    public function test_a_paid_checkout_activates_the_pending_enrollment(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['duration_days' => 30]);
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'dodo_checkout_session_id' => 'cks_test_123',
        ]);

        $this->sendEvent('msg_paid_1', 'payment.succeeded', [
            'payment_id' => 'pay_test_123',
            'status' => 'succeeded',
            'total_amount' => $plan->price_cents,
            'currency' => 'CAD',
            'checkout_session_id' => 'cks_test_123',
            'metadata' => [
                'user_id' => (string) $user->id,
                'plan_id' => (string) $plan->id,
                'enrollment_id' => (string) $enrollment->id,
            ],
        ])->assertOk();

        $enrollment->refresh();

        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->status);
        $this->assertSame('paid', $enrollment->payment_status);
        $this->assertSame('dodo', $enrollment->payment_provider);
        $this->assertSame('pay_test_123', $enrollment->provider_reference);
        $this->assertNotNull($enrollment->starts_at);
        $this->assertTrue($enrollment->expires_at->isFuture());
        $this->assertNotNull(DodoEvent::firstWhere('webhook_id', 'msg_paid_1')?->processed_at);
    }

    public function test_a_duplicate_webhook_event_is_ignored(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan();
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'dodo_checkout_session_id' => 'cks_test_dup',
        ]);
        $data = [
            'payment_id' => 'pay_test_dup',
            'status' => 'succeeded',
            'total_amount' => $plan->price_cents,
            'currency' => 'CAD',
            'checkout_session_id' => 'cks_test_dup',
            'metadata' => [
                'user_id' => (string) $user->id,
                'plan_id' => (string) $plan->id,
                'enrollment_id' => (string) $enrollment->id,
            ],
        ];

        $this->sendEvent('msg_dup', 'payment.succeeded', $data)->assertOk();
        $this->sendEvent('msg_dup', 'payment.succeeded', $data)
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $this->assertSame(1, DodoEvent::count());
        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->fresh()->status);
    }

    public function test_payment_failure_cancels_the_pending_enrollment(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan();
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'dodo_checkout_session_id' => 'cks_test_failed',
        ]);

        $this->sendEvent('msg_failed', 'payment.failed', [
            'payment_id' => 'pay_test_failed',
            'status' => 'failed',
            'checkout_session_id' => 'cks_test_failed',
            'metadata' => [
                'user_id' => (string) $user->id,
                'plan_id' => (string) $plan->id,
                'enrollment_id' => (string) $enrollment->id,
            ],
        ])->assertOk();

        $this->assertSame(Enrollment::STATUS_CANCELLED, $enrollment->fresh()->status);
        $this->assertSame('failed', $enrollment->fresh()->payment_status);
    }

    public function test_tax_added_to_the_dodo_total_still_activates_access(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['price_cents' => 999, 'duration_days' => 7]);
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'dodo_checkout_session_id' => 'cks_test_tax',
        ]);

        $this->sendEvent('msg_tax', 'payment.succeeded', [
            'payment_id' => 'pay_test_tax',
            'status' => 'succeeded',
            'total_amount' => 1129,
            'currency' => 'CAD',
            'checkout_session_id' => 'cks_test_tax',
            'metadata' => [
                'user_id' => (string) $user->id,
                'plan_id' => (string) $plan->id,
                'enrollment_id' => (string) $enrollment->id,
            ],
        ])->assertOk();

        $enrollment->refresh();
        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->status);
        $this->assertSame('paid', $enrollment->payment_status);
        $this->assertSame(1129, $enrollment->payment_amount_minor);
        $this->assertSame('pay_test_tax', $enrollment->provider_reference);
    }

    public function test_a_local_currency_payment_for_the_plan_product_activates_access(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan([
            'slug' => 'silver',
            'price_cents' => 2799,
            'currency' => 'cad',
            'duration_days' => 30,
        ]);
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'dodo_checkout_session_id' => 'cks_test_usd',
        ]);

        $this->sendEvent('msg_usd', 'payment.succeeded', [
            'payment_id' => 'pay_test_usd',
            'status' => 'succeeded',
            'total_amount' => 1949,
            'currency' => 'USD',
            'checkout_session_id' => 'cks_test_usd',
            'product_cart' => [[
                'product_id' => 'pdt_0NuXESEkiVQYQouqcC0R0',
                'quantity' => 1,
            ]],
            'metadata' => [
                'user_id' => (string) $user->id,
                'plan_id' => (string) $plan->id,
                'enrollment_id' => (string) $enrollment->id,
            ],
        ])->assertOk();

        $enrollment->refresh();
        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->status);
        $this->assertSame('paid', $enrollment->payment_status);
        $this->assertSame(1949, $enrollment->payment_amount_minor);
        $this->assertSame('USD', $enrollment->payment_currency);
    }

    public function test_a_local_currency_payment_without_the_plan_product_does_not_activate_access(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['slug' => 'silver', 'price_cents' => 2799]);
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'dodo_checkout_session_id' => 'cks_test_other',
        ]);

        $this->sendEvent('msg_other', 'payment.succeeded', [
            'payment_id' => 'pay_test_other',
            'status' => 'succeeded',
            'total_amount' => 1949,
            'currency' => 'USD',
            'checkout_session_id' => 'cks_test_other',
            'product_cart' => [[
                'product_id' => 'pdt_other_product',
                'quantity' => 1,
            ]],
            'metadata' => [
                'user_id' => (string) $user->id,
                'plan_id' => (string) $plan->id,
                'enrollment_id' => (string) $enrollment->id,
            ],
        ])->assertOk();

        $this->assertSame('pending', $enrollment->fresh()->payment_status);
        $this->assertSame(Enrollment::STATUS_PENDING, $enrollment->fresh()->status);
    }

    public function test_a_payment_with_the_wrong_amount_does_not_activate_access(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan();
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'dodo_checkout_session_id' => 'cks_test_locked',
        ]);

        $this->sendEvent('msg_locked', 'payment.succeeded', [
            'payment_id' => 'pay_test_locked',
            'status' => 'succeeded',
            'total_amount' => 1,
            'currency' => 'CAD',
            'checkout_session_id' => 'cks_test_locked',
            'metadata' => [
                'user_id' => (string) $user->id,
                'plan_id' => (string) $plan->id,
                'enrollment_id' => (string) $enrollment->id,
            ],
        ])->assertOk();

        $this->assertSame('pending', $enrollment->fresh()->payment_status);
        $this->assertSame(Enrollment::STATUS_PENDING, $enrollment->fresh()->status);
    }

    public function test_refunds_update_the_enrollment_status(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['duration_days' => 30]);
        $enrollment = $this->enroll($user, $plan, [
            'payment_provider' => 'dodo',
            'payment_status' => 'paid',
            'payment_currency' => 'CAD',
            'payment_amount_minor' => $plan->price_cents,
            'provider_reference' => 'pay_test_refund',
            'paid_at' => now(),
        ]);

        $this->sendEvent('msg_refund_partial', 'refund.succeeded', [
            'payment_id' => 'pay_test_refund',
            'amount' => 100,
            'currency' => 'CAD',
            'is_partial' => true,
            'status' => 'succeeded',
        ])->assertOk();

        $enrollment->refresh();
        $this->assertSame('partially_refunded', $enrollment->payment_status);
        $this->assertSame(100, $enrollment->refunded_amount_minor);
        $this->assertTrue($enrollment->isCurrentlyActive());

        $this->sendEvent('msg_refund_full', 'refund.succeeded', [
            'payment_id' => 'pay_test_refund',
            'currency' => 'CAD',
            'is_partial' => false,
            'status' => 'succeeded',
        ])->assertOk();

        $enrollment->refresh();
        $this->assertSame('refunded', $enrollment->payment_status);
        $this->assertSame(Enrollment::STATUS_REFUNDED, $enrollment->status);
        $this->assertSame($plan->price_cents, $enrollment->refunded_amount_minor);
    }

    public function test_the_return_page_confirms_a_dodo_payment_when_the_webhook_is_delayed(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['duration_days' => 30]);
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'dodo_checkout_session_id' => 'cks_test_return',
        ]);

        $this->app->instance(DodoClient::class, new class($user->id, $plan->id, $enrollment->id, $plan->price_cents) extends DodoClient
        {
            public function __construct(
                private int $userId,
                private int $planId,
                private int $enrollmentId,
                private int $amount,
            ) {
            }

            public function isConfigured(): bool
            {
                return true;
            }

            public function retrievePayment(string $id): array
            {
                return [
                    'payment_id' => $id,
                    'status' => 'succeeded',
                    'total_amount' => $this->amount,
                    'currency' => 'CAD',
                    'checkout_session_id' => 'cks_test_return',
                    'metadata' => [
                        'user_id' => (string) $this->userId,
                        'plan_id' => (string) $this->planId,
                        'enrollment_id' => (string) $this->enrollmentId,
                    ],
                ];
            }
        });

        $this->actingAs($user)
            ->get(route('payment.success', ['payment_id' => 'pay_test_return']))
            ->assertOk()
            ->assertSee('Votre accès est ouvert');

        $this->assertSame('paid', $enrollment->fresh()->payment_status);
        $this->assertTrue($enrollment->fresh()->isCurrentlyActive());
        $this->assertSame('pay_test_return', $enrollment->fresh()->provider_reference);
    }

    public function test_dodo_checkout_returns_to_the_success_page_with_the_enrollment(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan();
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
        ]);

        $source = file_get_contents(app_path('Services/Payments/DodoClient.php'));
        $this->assertStringContainsString("route('payment.success', ['enrollment' => \$enrollment->id])", $source);

        $returnUrl = route('payment.success', ['enrollment' => $enrollment->id]);
        $this->assertStringContainsString('enrollment='.$enrollment->id, $returnUrl);
    }

    public function test_return_page_shows_success_for_the_enrollment_after_dodo_confirms_payment(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['name' => 'Progression', 'duration_days' => 30]);
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_ACTIVE,
            'payment_provider' => 'dodo',
            'payment_status' => 'paid',
            'provider_reference' => 'pay_confirmed',
            'dodo_checkout_session_id' => 'cks_confirmed',
            'paid_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/paiement/succes?payment_id=pay_unknown_to_local_record&status=succeeded&enrollment='.$enrollment->id)
            ->assertOk()
            ->assertSee('Votre accès est ouvert')
            ->assertSee('Le paiement est confirmé')
            ->assertSee('Progression')
            ->assertDontSee('Paiement introuvable');

        $this->actingAs(User::factory()->create())
            ->get('/paiement/succes?enrollment='.$enrollment->id)
            ->assertOk()
            ->assertSee('Paiement introuvable')
            ->assertDontSee('Votre accès est ouvert');
    }

    public function test_return_page_finds_dodo_payment_from_checkout_metadata_when_payment_id_is_not_stored(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['duration_days' => 30]);
        $enrollment = $this->enroll($user, $plan, [
            'status' => Enrollment::STATUS_PENDING,
            'starts_at' => null,
            'expires_at' => null,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'payment_amount_minor' => $plan->price_cents,
            'payment_currency' => 'cad',
            'dodo_checkout_session_id' => 'cks_metadata_return',
        ]);

        $this->app->instance(DodoClient::class, new class($user->id, $plan->id, $enrollment->id, $plan->price_cents) extends DodoClient
        {
            public function __construct(
                private int $userId,
                private int $planId,
                private int $enrollmentId,
                private int $amount,
            ) {
            }

            public function isConfigured(): bool
            {
                return true;
            }

            public function retrievePayment(string $id): array
            {
                return [
                    'payment_id' => $id,
                    'status' => 'succeeded',
                    'total_amount' => $this->amount,
                    'currency' => 'CAD',
                    'checkout_session_id' => 'cks_metadata_return',
                    'metadata' => [
                        'user_id' => (string) $this->userId,
                        'plan_id' => (string) $this->planId,
                        'enrollment_id' => (string) $this->enrollmentId,
                    ],
                ];
            }

            public function retrieveCheckoutSession(string $id): array
            {
                return [
                    'payment_status' => 'succeeded',
                    'payment_id' => 'pay_metadata_return',
                ];
            }
        });

        $this->actingAs($user)
            ->get('/paiement/succes?payment_id=pay_metadata_return&status=succeeded')
            ->assertOk()
            ->assertSee('Votre accès est ouvert')
            ->assertSee('Le paiement est confirmé')
            ->assertDontSee('Paiement introuvable');

        $this->assertSame('paid', $enrollment->fresh()->payment_status);
    }

    private function sendEvent(string $webhookId, string $type, array $data)
    {
        $payload = json_encode([
            'business_id' => 'bus_test',
            'type' => $type,
            'timestamp' => now()->toIso8601String(),
            'data' => $data,
        ]);
        $timestamp = (string) time();
        $signature = base64_encode(hash_hmac('sha256', $webhookId.'.'.$timestamp.'.'.$payload, self::SIGNING_KEY, true));

        $this->app->forgetInstance(DodoClient::class);

        return $this->call('POST', '/dodo/webhook', [], [], [], [
            'HTTP_WEBHOOK_ID' => $webhookId,
            'HTTP_WEBHOOK_TIMESTAMP' => $timestamp,
            'HTTP_WEBHOOK_SIGNATURE' => 'v1,'.$signature,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }
}
