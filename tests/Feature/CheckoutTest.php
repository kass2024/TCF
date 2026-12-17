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

    public function test_an_active_member_is_redirected_away_from_either_checkout(): void
    {
        $user = $this->enrolledUser();
        $plan = $this->makePlan();

        $this->actingAs($user)->get(route('forfait', $plan->slug))->assertRedirect(route('dashboard'));
        $this->post(route('checkout', $plan->slug))->assertRedirect(route('dashboard'));
        $this->post(route('mopay.start', $plan->slug))->assertRedirect(route('dashboard'));
        $this->assertSame(1, Enrollment::count());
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
