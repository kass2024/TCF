<?php

namespace Tests\Feature;

use App\Models\Enrollment;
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

    public function test_formation_plans_are_managed_from_admin_and_reach_public_website(): void
    {
        $this->seed(PlanSeeder::class);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.formation-plans.index'))->assertOk()
            ->assertSee('Gestion des forfaits Formation')
            ->assertSee('Essentiel')->assertSee('Progression')->assertSee('Intensif')
            ->assertSee('Le plus populaire')->assertSee('+ Créer un forfait');

        $this->get(route('home'))->assertOk()
            ->assertSee('Essentiel')->assertSee('Progression')->assertSee('Intensif')
            ->assertSee('4 cours particuliers')->assertSee('8 cours particuliers')->assertSee('12 cours particuliers')
            ->assertSee('Le plus populaire')->assertSee('Choisir ce forfait');

        $this->get(route('page', 'page-formation'))->assertOk()
            ->assertSee('Nos forfaits de')->assertSee('formation individuelle')
            ->assertSee('Essentiel')->assertSee('Progression')->assertSee('Intensif')
            ->assertDontSee('Bronze Plus');

        $this->get(route('admin.formation-plans.edit', Plan::whereSlug('essentiel')->firstOrFail()))->assertOk()
            ->assertSee('name="lessons_count"', false)
            ->assertSee('name="lesson_minutes"', false)
            ->assertSee('name="features"', false)
            ->assertSee('name="popular"', false)
            ->assertSee('name="active"', false)
            ->assertSee('Aperçu sur le site');

        $response = $this->post(route('admin.formation-plans.store'), [
            'name' => 'Formation Express',
            'price' => '105,5',
            'lessons_count' => '6',
            'lesson_minutes' => '45',
            'duration_days' => '21',
            'description' => 'Formation accélérée avec un professeur.',
            'features' => "6 cours particuliers de 45 minutes\nCorrections détaillées",
            'popular' => '1',
            'active' => '1',
            'sort' => '0',
        ]);
        $created = Plan::where('name', 'Formation Express')->firstOrFail();
        $response->assertRedirect(route('admin.formation-plans.edit', $created));
        $this->assertSame(10550, $created->price_cents);
        $this->assertSame(6, $created->lessons_count);
        $this->assertSame(45, $created->lesson_minutes);
        $this->assertSame(21, $created->duration_days);
        $this->assertTrue($created->popular);
        $this->assertSame('formations', $created->group_key);

        $this->get(route('home'))->assertOk()
            ->assertSee('Formation Express')->assertSee('105,50')
            ->assertSee('6 cours particuliers')->assertSee('45 minutes par cours');

        $this->patch(route('admin.formation-plans.update', $created), [
            'name' => 'Formation Express Plus',
            'price' => '129,99',
            'lessons_count' => '7',
            'lesson_minutes' => '50',
            'duration_days' => '24',
            'description' => 'Description mise à jour.',
            'features' => '7 cours particuliers',
            'active' => '1',
        ])->assertRedirect(route('admin.formation-plans.edit', $created));
        $this->assertSame('Formation Express Plus', $created->fresh()->name);
        $this->assertSame(12999, $created->fresh()->price_cents);

        $this->post(route('admin.formation-plans.duplicate', $created))->assertRedirect();
        $copy = Plan::where('name', 'Copie de Formation Express Plus')->firstOrFail();
        $this->assertFalse($copy->active);
        $this->assertSame(7, $copy->lessons_count);

        $this->post(route('admin.formation-plans.toggle', $created))->assertRedirect();
        $this->assertFalse($created->fresh()->active);
        $this->get(route('home'))->assertOk()->assertDontSee('Formation Express Plus');

        $this->delete(route('admin.formation-plans.destroy', $copy))->assertRedirect(route('admin.formation-plans.index'));
        $this->assertNull(Plan::find($copy->id));
    }

    public function test_price_changes_do_not_affect_existing_customers_and_deactivation_keeps_access(): void
    {
        $this->seed(PlanSeeder::class);
        $plan = Plan::whereSlug('essentiel')->firstOrFail();
        $student = User::factory()->create();
        $payment = app(EnrollmentService::class)->startPending($student, $plan, 'stripe');
        $this->assertSame(25999, $payment->amount_cents);
        $this->assertSame(4, $payment->lessons_total);
        $this->assertSame(4, $payment->lessons_remaining);
        $this->assertSame(60, $payment->lesson_minutes);

        $this->actingAs(User::factory()->admin()->create())->patch(route('admin.formation-plans.update', $plan), [
            'name' => 'Essentiel',
            'price' => '149,99',
            'lessons_count' => '10',
            'lesson_minutes' => '90',
            'duration_days' => '45',
            'features' => 'Nouveaux cours',
            'active' => '0',
        ])->assertRedirect();

        $payment->refresh();
        $this->assertSame(25999, $payment->amount_cents);
        $this->assertSame(4, $payment->lessons_total);
        $this->assertSame(4, $payment->lessons_remaining);
        $this->assertSame('pending', $payment->payment_status);

        $this->assertSame(14999, $plan->fresh()->price_cents);
        $this->assertFalse($plan->fresh()->active);
        $this->assertSame(4, $payment->fresh()->lessons_total);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.formation-plans.edit', $plan))->assertOk();
        $this->actingAs($student)->delete(route('admin.formation-plans.destroy', $plan))->assertForbidden();
    }

    public function test_only_administrators_can_change_formation_packages(): void
    {
        $plan = $this->makePlan(['group_key' => 'formations', 'lessons_count' => 4, 'lesson_minutes' => 60]);
        $fields = ['name' => 'Autre nom', 'price' => '39,99', 'lessons_count' => 4, 'lesson_minutes' => 60, 'duration_days' => 30];

        $this->get(route('admin.formation-plans.index'))->assertRedirect(route('admin.login'));
        $student = User::factory()->create();
        $this->actingAs($student)->get(route('admin.formation-plans.index'))->assertForbidden();
        $this->get(route('admin.formation-plans.create'))->assertForbidden();
        $this->post(route('admin.formation-plans.store'), $fields)->assertForbidden();
        $this->get(route('admin.formation-plans.edit', $plan))->assertForbidden();
        $this->patch(route('admin.formation-plans.update', $plan), $fields)->assertForbidden();
        $this->assertSame(2999, $plan->refresh()->price_cents);

        $teacher = User::factory()->create(['role' => 'teacher']);
        $this->actingAs($teacher)->patch(route('admin.formation-plans.update', $plan), $fields)->assertForbidden();
        $this->assertSame(2999, $plan->refresh()->price_cents);
    }

    public function test_invalid_formation_prices_and_durations_cannot_be_saved(): void
    {
        $plan = $this->makePlan(['group_key' => 'formations', 'lessons_count' => 4, 'lesson_minutes' => 60]);
        $this->actingAs(User::factory()->admin()->create());

        foreach (['0,49', '-10', '9.999', '1000000,00', '1e3'] as $price) {
            $this->from(route('admin.formation-plans.edit', $plan))
                ->patch(route('admin.formation-plans.update', $plan), [
                    'name' => 'Nouveau nom', 'price' => $price, 'lessons_count' => 4,
                    'lesson_minutes' => 60, 'duration_days' => 30,
                ])
                ->assertRedirect(route('admin.formation-plans.edit', $plan))
                ->assertSessionHasErrors('price');
        }

        foreach (['-1', '1.5', '65536'] as $days) {
            $this->from(route('admin.formation-plans.edit', $plan))
                ->patch(route('admin.formation-plans.update', $plan), [
                    'name' => 'Nouveau nom', 'price' => '29,99', 'lessons_count' => 4,
                    'lesson_minutes' => 60, 'duration_days' => $days,
                ])
                ->assertRedirect(route('admin.formation-plans.edit', $plan))
                ->assertSessionHasErrors('duration_days');
        }

        $this->assertSame(2999, $plan->refresh()->price_cents);
        $this->assertSame('Forfait test', $plan->name);
    }

    public function test_every_plan_can_be_deleted_when_it_has_no_customers(): void
    {
        $admin = User::factory()->admin()->create();
        $unused = $this->makePlan(['name' => 'Forfait à supprimer']);
        $withCustomer = $this->makePlan(['name' => 'Forfait avec client']);
        $this->enroll(User::factory()->create(), $withCustomer);

        $this->actingAs($admin)->get(route('admin.plans.index'))->assertOk()
            ->assertSee(route('admin.plans.destroy', $unused), false)
            ->assertSee(route('admin.plans.destroy', $withCustomer), false);

        $this->delete(route('admin.plans.destroy', $unused))
            ->assertRedirect(route('admin.plans.index'));
        $this->assertNull(Plan::find($unused->id));

        $this->from(route('admin.plans.index'))->delete(route('admin.plans.destroy', $withCustomer))
            ->assertRedirect(route('admin.plans.index'))
            ->assertSessionHasErrors('plan');
        $this->assertNotNull(Plan::find($withCustomer->id));
    }

    public function test_existing_training_and_simulator_package_editing_still_works(): void
    {
        $this->seed(PlanSeeder::class);
        $practice = Plan::whereSlug('silver')->firstOrFail();
        $simulator = Plan::whereSlug('bronze-plus')->firstOrFail();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.plans.index'))->assertOk()
            ->assertSee('Forfaits')->assertSee('Essentiel')->assertSee('Entraînement Essentiel')->assertSee('Bronze Plus')
            ->assertSee('Entraînement et Simulateur');

        $this->get(route('admin.plans.edit', $practice))->assertOk()->assertSee('27,99')
            ->assertSee('name="description"', false)->assertSee('name="features"', false);
        $this->patch(route('admin.plans.update', $practice), [
            'name' => 'Entraînement Express',
            'price' => '35.25',
            'duration_days' => '1',
            'description' => 'Description personnalisée du forfait.',
            'features' => "Premier service inclus\nDeuxième service inclus",
        ])->assertRedirect(route('admin.plans.index'));
        $this->assertSame('Description personnalisée du forfait.', $practice->fresh()->description);
        $this->assertSame(['Premier service inclus', 'Deuxième service inclus'], $practice->fresh()->features);
        $this->patch(route('admin.plans.update', $simulator), ['name' => 'Simulation Découverte', 'price' => '27,40', 'duration_days' => '20'])
            ->assertRedirect(route('admin.plans.index'));

        $this->assertSame('Entraînement Express', $practice->fresh()->name);
        $this->assertSame(3525, $practice->fresh()->price_cents);
        $this->assertSame('Simulation Découverte', $simulator->fresh()->name);
        $this->assertSame(2740, $simulator->fresh()->price_cents);
    }
}
