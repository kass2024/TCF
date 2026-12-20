<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\Stripe\StripeClient;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_edits_reach_public_pricing_and_new_checkout_without_changing_existing_access(): void
    {
        $this->seed(PlanSeeder::class);
        $training = Plan::whereSlug('essentiel')->firstOrFail();
        $practice = Plan::whereSlug('silver')->firstOrFail();
        $simulator = Plan::whereSlug('bronze-plus')->firstOrFail();
        $previousPayment = $this->enroll(User::factory()->create(), $training, [
            'payment_provider' => 'stripe',
            'payment_status' => 'paid',
            'payment_amount_minor' => 9999,
        ]);
        $previousExpiry = $previousPayment->expires_at->toDateTimeString();
        $enrollments = app(EnrollmentService::class);
        $pendingPayment = $enrollments->startPending(User::factory()->create(), $training);
        $pendingPayment->update(['stripe_checkout_session_id' => 'cs_test_before_duration_edit']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.plans.index'))->assertOk()
            ->assertSee('Forfaits')->assertSee('Essentiel')->assertSee('Silver')->assertSee('Bronze Plus')
            ->assertSee('Entraînement et Simulateur')->assertSee('6 forfaits');

        $this->get(route('admin.plans.edit', $training))->assertOk()->assertSee('99,99')
            ->assertSee('name="duration_days"', false)->assertSee('value="15"', false);

        $this->patch(route('admin.plans.update', $training), [
            'name' => 'Formation Express',
            'price' => '105,5',
            'slug' => 'changed-slug',
            'duration_days' => '21',
        ])->assertRedirect(route('admin.plans.index'));
        $this->patch(route('admin.plans.update', $practice), ['name' => 'Entraînement Express', 'price' => '35.25', 'duration_days' => '1'])
            ->assertRedirect(route('admin.plans.index'));
        $this->patch(route('admin.plans.update', $simulator), ['name' => 'Simulation Découverte', 'price' => '27,40', 'duration_days' => '20'])
            ->assertRedirect(route('admin.plans.index'));

        $this->seed(PlanSeeder::class);
        $this->assertSame(10550, $training->refresh()->price_cents);
        $this->assertSame('essentiel', $training->slug);
        $this->assertSame(21, $training->duration_days);
        $this->assertSame('21 jours', $training->duration_label);
        $this->assertSame(20, $simulator->refresh()->duration_days);
        $this->assertEquals(5, $simulator->usage_limit);
        $this->assertSame(9999, $previousPayment->refresh()->amount_cents);
        $this->assertSame(9999, $previousPayment->payment_amount_minor);
        $this->assertSame($previousExpiry, $previousPayment->expires_at->toDateTimeString());
        $oldPurchase = $enrollments->activateFromCheckoutSession([
            'id' => 'cs_test_before_duration_edit', 'payment_status' => 'paid',
            'amount_total' => 9999, 'currency' => 'cad',
        ]);
        $this->assertTrue($oldPurchase->expires_at->equalTo($oldPurchase->starts_at->copy()->addDays(15)));

        $this->get(route('home'))->assertOk()
            ->assertSee('Formation Express')->assertSee('105,50 dollars')->assertSee('5 séances · 21 jours')
            ->assertSee('Entraînement Express')->assertSee('35,25 dollars')->assertSee('Accès : 1 jour')
            ->assertSee('Simulation Découverte')->assertSee('27,40 dollars')->assertSee('Accès : 20 jours');
        $this->get(route('page', 'page-formation'))->assertOk()->assertSee('Formation Express')->assertSee('105,50 dollars')->assertSee('21 jours');
        $this->get(route('practice'))->assertOk()->assertSee('Entraînement Express')->assertSee('35,25 dollars')->assertSee('Accès : 1 jour');
        $this->get(route('page', 'comprehension-ecrite-gr'))->assertOk()->assertSee('Simulation Découverte')->assertSee('Formation Express');
        $this->get(route('simulator'))->assertOk()->assertSee('Simulation Découverte')->assertSee('27,40 dollars')
            ->assertSee('Accès : 20 jours')->assertSee('5 usages');

        $student = User::factory()->create();
        $this->mock(StripeClient::class, function ($stripe): void {
            $stripe->shouldReceive('isConfigured')->once()->andReturnTrue();
            $stripe->shouldReceive('paymentMode')->once()->andReturn('test');
            $stripe->shouldReceive('createCheckoutSession')->once()->withArgs(function (array $payload): bool {
                $price = $payload['line_items'][0]['price_data'];

                return $price['unit_amount'] === 10550 && $price['product_data']['name'] === 'Formation Express';
            })->andReturn(['id' => 'cs_test_admin_pricing', 'url' => 'https://checkout.stripe.com/c/cs_test_admin_pricing']);
        });

        $this->actingAs($student)->get(route('forfait', $training->slug))->assertOk()
            ->assertSee('Formation Express')->assertSee('105,50 $')->assertSee('21 jours')
            ->assertDontSee('Durée de la formation : 15 jours');
        $this->post(route('checkout', $training->slug))
            ->assertRedirect('https://checkout.stripe.com/c/cs_test_admin_pricing');
        $purchase = $enrollments->activateFromCheckoutSession([
            'id' => 'cs_test_admin_pricing', 'payment_status' => 'paid',
            'amount_total' => 10550, 'currency' => 'cad',
        ]);
        $this->assertSame(10550, $purchase->payment_amount_minor);
        $this->assertTrue($purchase->expires_at->equalTo($purchase->starts_at->copy()->addDays(21)));
    }

    public function test_only_administrators_can_change_plan_details(): void
    {
        $plan = $this->makePlan();
        $fields = ['name' => 'Autre nom', 'price' => '39,99', 'duration_days' => '90'];

        $this->get(route('admin.plans.index'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.plans.index'))->assertForbidden();
        $this->get(route('admin.plans.edit', $plan))->assertForbidden();
        $this->patch(route('admin.plans.update', $plan), $fields)->assertForbidden();
        $this->assertSame(2999, $plan->refresh()->price_cents);
    }

    public function test_invalid_prices_and_durations_cannot_be_saved(): void
    {
        $plan = $this->makePlan();
        $this->actingAs(User::factory()->admin()->create());

        foreach (['0,49', '-10', '9.999', '1000000,00', '1e3', ['39,99']] as $price) {
            $this->from(route('admin.plans.edit', $plan))
                ->patch(route('admin.plans.update', $plan), ['name' => 'Nouveau nom', 'price' => $price])
                ->assertRedirect(route('admin.plans.edit', $plan))
                ->assertSessionHasErrors('price');
        }

        foreach (['-1', '1.5', '65536', ['45']] as $days) {
            $this->from(route('admin.plans.edit', $plan))
                ->patch(route('admin.plans.update', $plan), ['name' => 'Nouveau nom', 'price' => '29,99', 'duration_days' => $days])
                ->assertRedirect(route('admin.plans.edit', $plan))
                ->assertSessionHasErrors('duration_days');
        }

        $this->get(route('admin.plans.edit', $plan))->assertOk()->assertSee('29,99');
        $this->assertSame(30, $plan->refresh()->duration_days);
        $this->assertSame('Forfait test', $plan->refresh()->name);
        $this->assertSame(2999, $plan->price_cents);
    }
}
