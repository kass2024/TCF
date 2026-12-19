<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingAndPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_billing_only_shows_completed_payments(): void
    {
        $user = User::factory()->create();
        $paidPlan = $this->makePlan(['name' => 'Premium']);
        $pendingPlan = $this->makePlan(['name' => 'Standard']);

        $this->enroll($user, $paidPlan, [
            'payment_provider' => 'stripe',
            'payment_status' => 'paid',
            'stripe_checkout_session_id' => 'cs_live_paid_reference',
            'paid_at' => now(),
        ]);

        $this->enroll($user, $pendingPlan, [
            'status' => Enrollment::STATUS_PENDING,
            'payment_provider' => 'stripe',
            'payment_status' => 'pending',
            'stripe_checkout_session_id' => 'cs_live_pending_reference',
        ]);

        $this->actingAs($user)
            ->get(route('member.billing'))
            ->assertOk()
            ->assertSee('Premium')
            ->assertSee('cs_live_paid_reference')
            ->assertDontSee('Standard')
            ->assertDontSee('cs_live_pending_reference')
            ->assertDontSee('Reprendre le paiement')
            ->assertDontSee('Vérifier le paiement');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Paiement en attente')
            ->assertDontSee('Standard');

        $this->actingAs($user)->get(route('member.plans'))
            ->assertOk()
            ->assertDontSee('Paiement en attente')
            ->assertDontSee('Suivre le paiement');
    }

    public function test_home_page_has_whatsapp_open_graph_preview_with_tcf_and_tef(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('property="og:title"', false)
            ->assertSee('TCF & TEF Canada')
            ->assertSee('property="og:image"', false)
            ->assertSee('media/og-reussir-tcf-tef-canada.png', false)
            ->assertSee('og:image:width', false)
            ->assertSee('summary_large_image', false);
    }
}
