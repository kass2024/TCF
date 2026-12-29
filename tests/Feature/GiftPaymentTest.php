<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\PaymentLink;
use App\Models\Plan;
use App\Models\User;
use App\Services\Payments\DodoClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GiftPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_open_a_payment_link_and_see_the_plan_and_methods(): void
    {
        config(['services.dodo.enabled' => true]);
        $this->app->instance(DodoClient::class, new class extends DodoClient
        {
            public function isConfigured(): bool { return true; }

            public function productIdFor(Plan $plan): ?string { return 'pdt_test_silver'; }
        });
        $beneficiary = User::factory()->create(['name' => 'Awa Client']);
        $plan = $this->makePlan(['slug' => 'silver', 'name' => 'Entraînement Essentiel']);
        $link = PaymentLink::issue($beneficiary, $plan);

        $this->get(route('payment.link.show', ['token' => $link->token]))
            ->assertOk()
            ->assertSee('Payer le forfait de Awa Client')
            ->assertSee('Entraînement Essentiel')
            ->assertSee('Choisissez votre moyen de paiement')
            ->assertSee('Voir plus de moyens de paiement')
            ->assertDontSee($beneficiary->email);
    }

    public function test_a_guest_can_start_checkout_for_the_beneficiary_account(): void
    {
        config(['services.dodo.enabled' => true]);
        $beneficiary = User::factory()->create();
        $plan = $this->makePlan(['slug' => 'silver', 'price_cents' => 2799]);
        $link = PaymentLink::issue($beneficiary, $plan);

        $dodo = new class extends DodoClient
        {
            public ?int $userId = null;

            public ?string $returnUrl = null;

            public function isConfigured(): bool { return true; }

            public function paymentMode(): ?string { return 'test'; }

            public function productIdFor(Plan $plan): ?string { return 'pdt_test_silver'; }

            public function createCheckoutSession(
                Plan $plan,
                User $user,
                Enrollment $enrollment,
                ?string $preferredMethod = null,
                ?string $returnUrl = null,
                ?string $cancelUrl = null,
            ): array {
                $this->userId = $user->id;
                $this->returnUrl = $returnUrl;

                return [
                    'session_id' => 'cks_gift_123',
                    'checkout_url' => 'https://checkout.dodopayments.com/session/cks_gift_123',
                ];
            }
        };
        $this->app->instance(DodoClient::class, $dodo);

        $this->post(route('payment.link.checkout', ['token' => $link->token]), [
            'payment_method' => 'cashapp',
        ])->assertRedirect('https://checkout.dodopayments.com/session/cks_gift_123');

        $this->assertSame($beneficiary->id, $dodo->userId);
        $this->assertStringContainsString('/payer/'.$link->token.'/succes', (string) $dodo->returnUrl);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $beneficiary->id,
            'plan_id' => $plan->id,
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'dodo_checkout_session_id' => 'cks_gift_123',
        ]);
    }

    public function test_gift_payment_success_activates_the_beneficiary_enrollment(): void
    {
        $beneficiary = User::factory()->create();
        $plan = $this->makePlan(['slug' => 'silver', 'duration_days' => 30]);
        $link = PaymentLink::issue($beneficiary, $plan);
        $enrollment = $beneficiary->enrollments()->create([
            'plan_id' => $plan->id,
            'status' => Enrollment::STATUS_PENDING,
            'amount_cents' => $plan->price_cents,
            'currency' => 'cad',
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
            'dodo_checkout_session_id' => 'cks_gift_success',
        ]);

        $this->app->instance(DodoClient::class, new class($beneficiary->id, $plan->id, $enrollment->id, $plan->price_cents) extends DodoClient
        {
            public function __construct(
                private int $userId,
                private int $planId,
                private int $enrollmentId,
                private int $amount,
            ) {}

            public function isConfigured(): bool { return true; }

            public function retrievePayment(string $id): array
            {
                return [
                    'payment_id' => $id,
                    'status' => 'succeeded',
                    'total_amount' => $this->amount,
                    'currency' => 'CAD',
                    'checkout_session_id' => 'cks_gift_success',
                    'product_cart' => [['product_id' => 'pdt_0NuXESEkiVQYQouqcC0R0', 'quantity' => 1]],
                    'metadata' => [
                        'user_id' => (string) $this->userId,
                        'plan_id' => (string) $this->planId,
                        'enrollment_id' => (string) $this->enrollmentId,
                    ],
                ];
            }
        });

        $this->get(route('payment.link.success', [
            'token' => $link->token,
            'payment_id' => 'pay_gift_success',
            'enrollment' => $enrollment->id,
        ]))->assertOk()->assertSee('Paiement confirmé')->assertSee($beneficiary->name);

        $enrollment->refresh();
        $this->assertSame('paid', $enrollment->payment_status);
        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->status);
    }

    public function test_an_expired_payment_link_cannot_start_checkout(): void
    {
        config(['services.dodo.enabled' => true]);
        $beneficiary = User::factory()->create();
        $plan = $this->makePlan(['slug' => 'silver']);
        $link = PaymentLink::issue($beneficiary, $plan);
        $link->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->get(route('payment.link.show', ['token' => $link->token]))
            ->assertOk()
            ->assertSee('Ce lien de paiement n’est plus utilisable');

        $this->post(route('payment.link.checkout', ['token' => $link->token]), ['payment_method' => 'credit'])
            ->assertRedirect(route('payment.link.show', ['token' => $link->token]));
        $this->assertSame(0, Enrollment::count());
    }

    public function test_the_checkout_page_shows_a_copyable_payment_link_for_the_selected_plan(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['slug' => 'silver', 'name' => 'Entraînement Essentiel']);

        $this->actingAs($user)
            ->get(route('forfait', $plan->slug))
            ->assertOk()
            ->assertSee('Faire payer ce forfait par quelqu’un d’autre')
            ->assertSee('Copier le lien');

        $link = PaymentLink::where('user_id', $user->id)->where('plan_id', $plan->id)->firstOrFail();
        $this->assertStringContainsString($link->token, route('payment.link.show', ['token' => $link->token]));
    }
}
