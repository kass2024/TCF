<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FigmaDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_matches_the_updated_figma_overview(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create(['name' => 'Awa Diallo', 'email' => 'awa@example.com']);
        $plan = $this->makePlan(['name' => 'Formation Progression', 'price_cents' => 47999]);
        $this->enroll($student, $plan, [
            'payment_provider' => 'dodo',
            'payment_status' => 'paid',
            'payment_mode' => 'live',
            'payment_currency' => 'cad',
            'payment_amount_minor' => 47999,
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('À traiter')
            ->assertSee('Aucun paiement en attente')
            ->assertSee('Aucun test non terminé')
            ->assertSee('Banque de tests')
            ->assertSee('séries publiées')
            ->assertSee('Derniers paiements')
            ->assertSee('<th>Mode</th>', false)
            ->assertSee('<th>Résultat</th>', false)
            ->assertSee('Awa Diallo')
            ->assertSee('awa@example.com')
            ->assertSee('Formation Progression')
            ->assertSee('Réel');
    }

    public function test_student_dashboard_matches_the_updated_figma_overview(): void
    {
        $user = User::factory()->create(['name' => 'Marie']);
        $plan = $this->makePlan(['name' => 'Formation Progression', 'price_cents' => 47999, 'duration_days' => 75]);
        $this->enroll($user, $plan, ['expires_at' => now()->addDays(63)]);
        $this->makeTest(['title' => 'Test de compréhension écrite', 'skill' => 'reading']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bonjour Marie')
            ->assertSee('Votre accès Formation Progression est ouvert jusqu’au')
            ->assertSee('encore 63 jours')
            ->assertSee('Votre objectif')
            ->assertSee('Objectif : NCLC 7 au TCF Canada')
            ->assertSee('dashboard-level-bars', false)
            ->assertSee('Aucun résultat')
            ->assertSee('Trois choses à faire')
            ->assertSee('dashboard-activity-value', false)
            ->assertSee('Passer un test de');
    }
}
