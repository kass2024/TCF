<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\User;
use App\Services\Stripe\StripeClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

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

            public function createCheckoutSession(array $payload): array
            {
                return [
                    'id' => 'cs_test_abc',
                    'url' => 'https://checkout.stripe.com/c/cs_test_abc',
                ];
            }
        });

        $this->actingAs($user)
            ->post(route('checkout', $plan->slug))
            ->assertRedirect('https://checkout.stripe.com/c/cs_test_abc');

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => Enrollment::STATUS_PENDING,
            'stripe_checkout_session_id' => 'cs_test_abc',
        ]);
    }

    public function test_client_panel_shows_current_plan_and_offers_upgrade_payment(): void
    {
        $user = User::factory()->create();
        $current = $this->enroll($user, $this->makePlan(['name' => 'Essentiel', 'price_cents' => 9999]), [
            'payment_provider' => 'stripe',
            'payment_status' => 'paid',
        ]);
        $upgrade = $this->makePlan(['name' => 'Premium', 'price_cents' => 14999, 'duration_days' => 30]);

        $this->actingAs($user)->get(route('member.plans'))
            ->assertOk()
            ->assertSee('Forfait actuel')
            ->assertSee('Essentiel')
            ->assertSee('Mettre à niveau')
            ->assertSee('Payer 149,99 $')
            ->assertSee(route('forfait', $upgrade->slug), false);

        $this->get(route('forfait', $upgrade->slug))
            ->assertOk()
            ->assertSee('member-shell', false)
            ->assertSee('Forfait actuel · Essentiel')
            ->assertSee('Payer 149,99 $ par carte', false);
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
        $user = User::factory()->create();
        $current = $this->enroll($user, $this->makePlan(['name' => 'Essentiel']), [
            'payment_provider' => 'stripe',
            'payment_status' => 'paid',
        ]);
        $originalExpiry = $current->expires_at->toDateTimeString();
        $upgrade = $this->makePlan(['name' => 'Premium', 'price_cents' => 14999, 'duration_days' => 45]);
        $anotherPlan = $this->makePlan(['name' => 'Platinum', 'price_cents' => 19999]);
        $test = $this->makeTest();
        $stripe = new class extends StripeClient
        {
            public bool $paid = false;

            public function isConfigured(): bool
            {
                return true;
            }

            public function createCheckoutSession(array $payload): array
            {
                if ($payload['line_items'][0]['price_data']['unit_amount'] !== 14999) {
                    throw new \LogicException('Checkout must use the listed upgrade price.');
                }

                return ['id' => 'cs_test_upgrade', 'url' => 'https://checkout.stripe.com/c/cs_test_upgrade'];
            }

            public function retrieveCheckoutSession(string $id): array
            {
                return [
                    'id' => $id, 'status' => $this->paid ? 'complete' : 'open',
                    'payment_status' => $this->paid ? 'paid' : 'unpaid',
                    'amount_total' => 14999, 'currency' => 'cad', 'livemode' => false,
                    'url' => 'https://checkout.stripe.com/c/cs_test_upgrade',
                ];
            }
        };
        $this->app->instance(StripeClient::class, $stripe);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('Vue d’ensemble')->assertSee('Essentiel')->assertSee(route('member.billing'), false);
        $this->get(route('member.tests'))->assertOk()->assertSee($test->title)->assertSee('Commencer');
        $this->get(route('member.results'))->assertOk();
        $this->get(route('member.plans'))->assertOk()->assertSee('Essentiel')
            ->assertSee(route('forfait', $upgrade->slug), false);
        $this->get(route('forfait', $upgrade->slug))->assertOk()->assertSee('Essentiel');
        $this->post(route('checkout', $upgrade->slug))->assertRedirect('https://checkout.stripe.com/c/cs_test_upgrade');

        $pending = $user->enrollments()->where('plan_id', $upgrade->id)->sole();
        $this->assertSame($current->id, $pending->upgrade_from_id);
        $this->assertSame($current->id, $user->activeEnrollment()->id);
        $this->post(route('checkout', $anotherPlan->slug))->assertRedirect(route('member.billing'));
        $this->assertDatabaseCount('enrollments', 2);
        $this->post(route('member.payments.resume', $pending))->assertRedirect('https://checkout.stripe.com/c/cs_test_upgrade');

        $stripe->paid = true;
        $this->post(route('member.payments.refresh', $pending))->assertRedirect(route('member.billing'));
        $this->assertSame($pending->id, $user->activeEnrollment()->id);
        $this->assertSame($originalExpiry, $current->fresh()->expires_at->toDateTimeString());
        $this->assertTrue($pending->fresh()->expires_at->equalTo($pending->fresh()->starts_at->addDays(45)));
        $this->get(route('member.billing'))->assertOk()->assertSee('Premium')
            ->assertSee('Mise à niveau depuis Essentiel')->assertSee('cs_test_upgrade');

        $this->actingAs(User::factory()->create())->post(route('member.payments.refresh', $pending))->assertNotFound();
        $this->post(route('member.payments.resume', $pending))->assertNotFound();
    }

    public function test_repeated_checkout_resumes_the_original_stripe_session(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan();
        $payment = app(\App\Services\EnrollmentService::class)->startPending($user, $plan);
        $payment->update(['stripe_checkout_session_id' => 'cs_test_existing']);

        $this->app->instance(StripeClient::class, new class extends StripeClient
        {
            public function isConfigured(): bool { return true; }

            public function retrieveCheckoutSession(string $id): array
            {
                return ['status' => 'open', 'url' => 'https://checkout.stripe.com/c/cs_test_existing'];
            }

            public function createCheckoutSession(array $payload): array
            {
                throw new \LogicException('A duplicate session must not be created.');
            }
        });

        $this->actingAs($user)->post(route('checkout', $plan->slug))
            ->assertRedirect('https://checkout.stripe.com/c/cs_test_existing');

        $this->assertSame(1, Enrollment::count());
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
