<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\User;
use App\Services\Analytics\VisitorGeoService;
use App\Services\EnrollmentService;
use App\Services\Payments\DodoClient;
use App\Services\Stripe\StripeClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_keeps_the_cad_price_and_shows_the_local_equivalent(): void
    {
        Http::fake([
            'https://open.er-api.com/v6/latest/CAD' => Http::response([
                'result' => 'success',
                'base_code' => 'CAD',
                'time_last_update_unix' => now()->timestamp,
                'rates' => ['KES' => 100],
            ]),
        ]);
        $this->app->instance(VisitorGeoService::class, new class extends VisitorGeoService
        {
            public function locate(?string $ip): array
            {
                return ['country_code' => 'KE', 'country' => 'Kenya', 'region' => null, 'city' => null, 'isp' => null];
            }
        });
        $plan = $this->makePlan(['price_cents' => 12000, 'currency' => 'cad']);

        $this->get(route('forfait', $plan->slug))
            ->assertOk()
            ->assertSee('120,0')
            ->assertSee('CAD')
            ->assertSee('12 000,0 KES')
            ->assertDontSee('USD');
    }

    public function test_checkout_creates_a_pending_enrollment_and_redirects_to_stripe(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan();

        $this->app->instance(StripeClient::class, new class extends StripeClient
        {
            public function isConfigured(): bool
            {
                return true;
            }

            public function paymentMode(): ?string
            {
                return 'test';
            }

            public function createCheckoutSession(array $payload): array
            {
                return [
                    'id' => 'cs_test_abc',
                    'url' => 'https://checkout.stripe.com/c/pay/cs_test_abc',
                ];
            }
        });

        $this->actingAs($user)
            ->post(route('checkout', $plan->slug))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_abc');

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => Enrollment::STATUS_PENDING,
            'payment_provider' => 'stripe',
            'payment_status' => 'pending',
            'payment_mode' => 'test',
            'stripe_checkout_session_id' => 'cs_test_abc',
        ]);
    }

    public function test_success_page_confirms_a_paid_stripe_checkout(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['duration_days' => 30]);
        $enrollment = app(EnrollmentService::class)->startPending($user, $plan, 'stripe', ['payment_mode' => 'live']);
        $enrollment->update(['stripe_checkout_session_id' => 'cs_live_paid_abc']);

        $this->app->instance(StripeClient::class, new class($plan->price_cents, $plan->currency) extends StripeClient
        {
            public function __construct(private int $amount, private string $currency) {}

            public function isConfigured(): bool
            {
                return true;
            }

            public function retrieveCheckoutSession(string $id): array
            {
                return [
                    'id' => $id,
                    'payment_status' => 'paid',
                    'amount_total' => $this->amount,
                    'currency' => $this->currency,
                    'payment_intent' => 'pi_live_paid_abc',
                    'livemode' => true,
                ];
            }
        });

        $this->actingAs($user)
            ->get(route('payment.success', ['session_id' => 'cs_live_paid_abc']))
            ->assertOk()
            ->assertSee('Votre accès est ouvert')
            ->assertSee($plan->name);

        $enrollment->refresh();
        $this->assertSame('paid', $enrollment->payment_status);
        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->status);
        $this->assertSame('pi_live_paid_abc', $enrollment->stripe_payment_intent_id);
        $this->assertTrue($enrollment->isCurrentlyActive());
    }

    public function test_a_stale_dodo_pending_enrollment_is_replaced_by_stripe(): void
    {
        $user = User::factory()->create();
        $this->enroll($user, $this->makePlan(['name' => 'Essentiel']), [
            'payment_provider' => 'dodo',
            'payment_status' => 'paid',
        ]);
        $plan = $this->makePlan(['name' => 'Premium', 'price_cents' => 14999]);
        $old = app(EnrollmentService::class)->startPending($user, $plan, 'dodo', [
            'payment_mode' => 'test',
            'upgrade_from_id' => $user->activeEnrollment()->id,
        ]);
        $old->update(['dodo_checkout_session_id' => 'cks_old_pending']);

        $this->app->instance(StripeClient::class, new class extends StripeClient
        {
            public function isConfigured(): bool { return true; }

            public function paymentMode(): ?string { return 'live'; }

            public function createCheckoutSession(array $payload): array
            {
                return ['id' => 'cs_live_new', 'url' => 'https://checkout.stripe.com/c/pay/cs_live_new'];
            }
        });

        $this->actingAs($user)->post(route('checkout', $plan->slug))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_live_new');

        $this->assertSame('cancelled', $old->fresh()->payment_status);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'payment_provider' => 'stripe',
            'payment_status' => 'pending',
            'stripe_checkout_session_id' => 'cs_live_new',
        ]);
    }

    public function test_checkout_explains_when_stripe_is_not_configured(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan();
        $this->app->instance(StripeClient::class, new StripeClient(null, null));

        $this->actingAs($user)
            ->from(route('forfait', $plan->slug))
            ->post(route('checkout', $plan->slug))
            ->assertRedirect(route('forfait', $plan->slug))
            ->assertSessionHasErrors('stripe');

        $this->assertSame(0, Enrollment::count());
    }

    public function test_client_panel_shows_current_plan_and_offers_upgrade_payment(): void
    {
        $user = User::factory()->create();
        $this->enroll($user, $this->makePlan(['name' => 'Essentiel', 'price_cents' => 9999]), [
            'payment_provider' => 'dodo',
            'payment_status' => 'paid',
        ]);
        $upgrade = $this->makePlan(['name' => 'Premium', 'price_cents' => 14999, 'duration_days' => 30]);

        $this->actingAs($user)->get(route('member.plans'))
            ->assertOk()
            ->assertSee('Forfait actuel')
            ->assertSee('Essentiel')
            ->assertSee('Mettre à niveau')
            ->assertSee('Payer 150,0 CAD')
            ->assertSee(route('forfait', $upgrade->slug), false);

        $this->get(route('forfait', $upgrade->slug))
            ->assertOk()
            ->assertSee('Finalisez votre paiement')
            ->assertSee('Forfait Premium')
            ->assertSee('Stripe')
            ->assertSee('Continuer vers le paiement');
    }

    public function test_an_active_member_is_redirected_away_from_either_checkout(): void
    {
        $user = $this->enrolledUser();
        $plan = $this->makePlan();

        $this->actingAs($user)->get(route('forfait', $plan->slug))->assertRedirect(route('dashboard'));
        $this->post(route('checkout', $plan->slug))->assertRedirect(route('dashboard'));
        $this->post(route('mopay.start', $plan->slug))->assertRedirect(route('dashboard'));
        $this->assertSame(1, Enrollment::count());
    }

    public function test_active_member_can_upgrade_and_keep_access_until_confirmation(): void
    {
        config(['services.dodo.enabled' => true]);
        $user = User::factory()->create();
        $current = $this->enroll($user, $this->makePlan(['name' => 'Essentiel']), [
            'payment_provider' => 'dodo',
            'payment_status' => 'paid',
        ]);
        $originalExpiry = $current->expires_at->toDateTimeString();
        $upgrade = $this->makePlan(['name' => 'Premium', 'price_cents' => 14999, 'duration_days' => 45]);
        $anotherPlan = $this->makePlan(['name' => 'Platinum', 'price_cents' => 19999]);
        $test = $this->makeTest();
        $dodo = new class extends DodoClient
        {
            public bool $paid = false;

            public array $metadata = [];

            public string $sessionId = 'cks_test_upgrade';

            public function isConfigured(): bool
            {
                return true;
            }

            public function paymentMode(): ?string
            {
                return 'test';
            }

            public function createCheckoutSession(Plan $plan, User $user, Enrollment $enrollment, ?string $preferredMethod = null, ?string $returnUrl = null, ?string $cancelUrl = null): array
            {
                if ($enrollment->amount_cents !== 14999) {
                    throw new \LogicException('Checkout must use the listed upgrade price.');
                }

                $this->metadata = [
                    'user_id' => (string) $user->id,
                    'plan_id' => (string) $plan->id,
                    'enrollment_id' => (string) $enrollment->id,
                ];
                $this->sessionId = $enrollment->dodo_checkout_session_id === 'cks_test_upgrade'
                    ? 'cks_test_upgrade_2'
                    : 'cks_test_upgrade';

                return [
                    'session_id' => $this->sessionId,
                    'checkout_url' => 'https://test.checkout.dodopayments.com/session/'.$this->sessionId,
                ];
            }

            public function retrieveCheckoutSession(string $id): array
            {
                return [
                    'id' => $id,
                    'payment_status' => $this->paid ? 'succeeded' : null,
                    'payment_id' => $this->paid ? 'pay_test_upgrade' : null,
                ];
            }

            public function retrievePayment(string $id): array
            {
                return [
                    'payment_id' => $id,
                    'status' => 'succeeded',
                    'total_amount' => 14999,
                    'currency' => 'CAD',
                    'checkout_session_id' => $this->sessionId,
                    'metadata' => $this->metadata,
                ];
            }
        };
        $this->app->instance(DodoClient::class, $dodo);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('Vue d’ensemble')->assertSee('Essentiel')->assertSee(route('member.billing'), false);
        $this->get(route('member.tests'))->assertOk()->assertSee($test->title)->assertSee('Commencer');
        $this->get(route('member.results'))->assertOk();
        $this->get(route('member.plans'))->assertOk()->assertSee('Essentiel')
            ->assertSee(route('forfait', $upgrade->slug), false);
        $this->get(route('forfait', $upgrade->slug))->assertOk()->assertSee('Finalisez votre paiement')->assertSee('Forfait Premium');
        $this->post(route('checkout', $upgrade->slug))
            ->assertRedirect('https://test.checkout.dodopayments.com/session/cks_test_upgrade');

        $pending = $user->enrollments()->where('plan_id', $upgrade->id)->sole();
        $this->assertSame($current->id, $pending->upgrade_from_id);
        $this->assertSame($current->id, $user->activeEnrollment()->id);
        $this->assertSame('cks_test_upgrade', $pending->dodo_checkout_session_id);
        $this->post(route('checkout', $anotherPlan->slug))->assertRedirect(route('member.billing'));
        $this->assertDatabaseCount('enrollments', 2);
        $this->post(route('member.payments.resume', $pending))
            ->assertRedirect('https://test.checkout.dodopayments.com/session/cks_test_upgrade_2');
        $this->assertSame('cks_test_upgrade_2', $pending->fresh()->dodo_checkout_session_id);

        $dodo->paid = true;
        $this->post(route('member.payments.refresh', $pending))->assertRedirect(route('member.billing'));
        $this->assertSame($pending->id, $user->activeEnrollment()->id);
        $this->assertSame($originalExpiry, $current->fresh()->expires_at->toDateTimeString());
        $this->assertTrue($pending->fresh()->expires_at->equalTo($pending->fresh()->starts_at->addDays(45)));
        $this->get(route('member.billing'))->assertOk()->assertSee('Premium')
            ->assertSee('Mise à niveau depuis Essentiel')
            ->assertSee('Dodo Payments')
            ->assertSee('pay_test_upgrade');

        $this->actingAs(User::factory()->create())->post(route('member.payments.refresh', $pending))->assertNotFound();
        $this->post(route('member.payments.resume', $pending))->assertNotFound();
    }

    public function test_repeated_checkout_creates_a_fresh_dodo_session_for_the_same_enrollment(): void
    {
        config(['services.dodo.enabled' => true]);
        $user = User::factory()->create();
        $plan = $this->makePlan();
        $payment = app(EnrollmentService::class)->startPending($user, $plan, 'dodo', ['payment_mode' => 'test']);
        $payment->update(['dodo_checkout_session_id' => 'cks_test_existing']);

        $this->app->instance(DodoClient::class, new class extends DodoClient
        {
            public function isConfigured(): bool { return true; }

            public function paymentMode(): ?string { return 'test'; }

            public function createCheckoutSession(Plan $plan, User $user, Enrollment $enrollment, ?string $preferredMethod = null, ?string $returnUrl = null, ?string $cancelUrl = null): array
            {
                return [
                    'session_id' => 'cks_test_new',
                    'checkout_url' => 'https://test.checkout.dodopayments.com/session/cks_test_new',
                ];
            }
        });

        $this->actingAs($user)->post(route('checkout', $plan->slug))
            ->assertRedirect('https://test.checkout.dodopayments.com/session/cks_test_new');

        $this->assertSame(1, Enrollment::count());
        $this->assertSame('cks_test_new', $payment->fresh()->dodo_checkout_session_id);
    }

    public function test_checkout_explains_when_dodo_is_not_configured(): void
    {
        config(['services.dodo.enabled' => true]);
        $user = User::factory()->create();
        $plan = $this->makePlan();

        $this->app->instance(DodoClient::class, new DodoClient(null, null));

        $this->actingAs($user)
            ->from(route('forfait', $plan->slug))
            ->post(route('checkout', $plan->slug))
            ->assertRedirect(route('forfait', $plan->slug))
            ->assertSessionHasErrors('dodo');

        $this->assertSame(0, Enrollment::count());
    }

    public function test_a_guest_cannot_start_a_checkout(): void
    {
        $plan = $this->makePlan();

        $this->post(route('checkout', $plan->slug))->assertRedirect(route('login'));
    }

    public function test_an_inactive_plan_cannot_be_bought(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['active' => false]);

        $this->actingAs($user)
            ->post(route('checkout', $plan->slug))
            ->assertNotFound();
    }
}
