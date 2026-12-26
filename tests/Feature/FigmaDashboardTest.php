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

    public function test_student_dashboard_shows_the_active_plan_and_links_to_member_pages(): void
    {
        $user = User::factory()->create(['name' => 'Marie']);
        $plan = $this->makePlan(['name' => 'Formation Progression', 'price_cents' => 47999, 'duration_days' => 75]);
        $this->travelTo(now()->startOfMinute());
        $this->enroll($user, $plan, ['expires_at' => now()->addDays(63)]);
        $this->makeTest(['title' => 'Test de compréhension écrite', 'skill' => 'reading']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bonjour Marie')
            ->assertSee('<h2 id="portal-current-plan-heading">Formation Progression</h2>', false)
            ->assertSee('Accès actif')
            ->assertSee('Valable jusqu’au '.now()->addDays(63)->translatedFormat('j F Y'))
            ->assertSee('63 jours restants')
            ->assertSee('Vos niveaux')
            ->assertSee('Objectif NCLC 7')
            ->assertSee(route('member.lessons'), false)
            ->assertSee(route('member.billing'), false)
            ->assertSee(route('member.referrals'), false)
            ->assertSee('dashboard-level-bars', false)
            ->assertSee('Aucun résultat')
            ->assertSee('Trois choses à faire')
            ->assertSee('dashboard-activity-value', false)
            ->assertSee('Passer un test de');

        $response = $this->get(route('member.referrals'))
            ->assertOk()
            ->assertSee('Formation Progression');

        $link = preg_quote(route('member.referrals'), '~');
        $this->assertMatchesRegularExpression('~href="'.$link.'"\s+aria-current="page"~', $response->getContent());
    }

    public function test_an_expired_plan_is_not_presented_as_active_on_the_dashboard(): void
    {
        $user = User::factory()->create();
        $plan = $this->makePlan(['name' => 'Formation échue']);
        $this->enroll($user, $plan, ['expires_at' => now()->subMinute()]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aucun forfait actif')
            ->assertDontSee('Formation échue')
            ->assertDontSee('Accès actif');
    }
}
