<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\PromoCode;
use App\Models\ReferralCommission;
use App\Models\User;
use App\Services\Referrals\ReferralService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_generate_a_single_use_promo_code(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = $this->makePlan(['name' => 'Formation Progression']);

        $this->signIn($admin);
        $this->post(route('admin.promos.store'), [
            'plan_id' => $plan->id,
            'assigned_email' => 'Client@Example.com',
            'note' => 'Geste commercial',
        ])->assertRedirect();

        $promo = PromoCode::firstOrFail();
        $this->assertSame($plan->id, $promo->plan_id);
        $this->assertSame('client@example.com', $promo->assigned_email);
        $this->assertSame('Geste commercial', $promo->note);
        $this->assertSame($admin->id, $promo->created_by);
        $this->assertMatchesRegularExpression('/^PROMO-[A-Z0-9]{8}$/', $promo->code);
        $this->assertNull($promo->used_at);

        $this->get(route('admin.promos.index'))
            ->assertOk()
            ->assertSee($promo->code)
            ->assertSee('Codes promo à usage unique')
            ->assertSee('Formation Progression');
        $this->get(route('admin.payments'))
            ->assertOk()
            ->assertSee('Vue d’ensemble')
            ->assertDontSee($promo->code);
    }

    public function test_a_client_can_redeem_a_promo_code_and_get_full_access_once(): void
    {
        $plan = $this->makePlan(['name' => 'Formation Essentiel', 'price_cents' => 25999, 'duration_days' => 45]);
        $promo = PromoCode::create(['code' => 'PROMO-TEST1234', 'plan_id' => $plan->id]);
        $client = User::factory()->create();

        $this->signIn($client);
        $this->post(route('checkout.promo', $plan->slug), ['promo_code' => 'promo-test1234'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $enrollment = Enrollment::where('user_id', $client->id)->firstOrFail();
        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->status);
        $this->assertSame('paid', $enrollment->payment_status);
        $this->assertSame('promo', $enrollment->payment_provider);
        $this->assertSame(0, $enrollment->payment_amount_minor);
        $this->assertSame($promo->code, $enrollment->provider_reference);
        $this->assertTrue($enrollment->isCurrentlyActive());
        $this->assertNotNull($enrollment->expires_at);
        $this->assertNotNull($client->fresh()->activePaidEnrollment());

        $promo->refresh();
        $this->assertNotNull($promo->used_at);
        $this->assertSame($client->id, $promo->used_by_user_id);
        $this->assertSame($enrollment->id, $promo->enrollment_id);

        $other = User::factory()->create();
        $this->signIn($other);
        $this->post(route('checkout.promo', $plan->slug), ['promo_code' => 'PROMO-TEST1234'])
            ->assertSessionHasErrors('promo_code');
        $this->assertSame(1, Enrollment::count());
    }

    public function test_a_promo_code_cannot_be_reused_even_by_the_same_client(): void
    {
        $plan = $this->makePlan();
        $promo = PromoCode::create(['code' => 'PROMO-ONCE1234', 'plan_id' => $plan->id]);
        $client = User::factory()->create();
        $this->signIn($client);

        $this->post(route('checkout.promo', $plan->slug), ['promo_code' => $promo->code])->assertRedirect(route('dashboard'));
        $this->post(route('checkout.promo', $plan->slug), ['promo_code' => $promo->code])->assertSessionHasErrors('promo_code');
        $this->assertSame(1, Enrollment::count());
    }

    public function test_a_promo_code_is_locked_to_its_plan_and_assigned_email(): void
    {
        $plan = $this->makePlan(['name' => 'Forfait A']);
        $otherPlan = $this->makePlan(['name' => 'Forfait B']);
        $promo = PromoCode::create([
            'code' => 'PROMO-LOCK1234',
            'plan_id' => $plan->id,
            'assigned_email' => 'reserve@example.com',
        ]);

        $wrongPlanUser = User::factory()->create(['email' => 'reserve@example.com']);
        $this->signIn($wrongPlanUser);
        $this->post(route('checkout.promo', $otherPlan->slug), ['promo_code' => $promo->code])
            ->assertSessionHasErrors('promo_code');
        $this->assertNull($promo->fresh()->used_at);

        $this->post(route('checkout.promo', $plan->slug), ['promo_code' => $promo->code])->assertRedirect(route('dashboard'));
        $this->assertNotNull($promo->fresh()->used_at);
    }

    public function test_a_promo_code_cannot_be_used_by_another_email(): void
    {
        $plan = $this->makePlan(['name' => 'Forfait A']);
        $promo = PromoCode::create([
            'code' => 'PROMO-MAIL1234',
            'plan_id' => $plan->id,
            'assigned_email' => 'reserve@example.com',
        ]);

        $wrongUser = User::factory()->create(['email' => 'autre@example.com']);
        $this->signIn($wrongUser);
        $this->post(route('checkout.promo', $plan->slug), ['promo_code' => $promo->code])
            ->assertSessionHasErrors('promo_code');

        $this->assertNull($promo->fresh()->used_at);
        $this->assertSame(0, Enrollment::count());
    }

    public function test_invalid_codes_and_non_members_are_rejected(): void
    {
        $plan = $this->makePlan();
        $client = User::factory()->create();
        $this->signIn($client);

        $this->post(route('checkout.promo', $plan->slug), ['promo_code' => 'PROMO-UNKNOWN1'])
            ->assertSessionHasErrors('promo_code');
        $this->assertSame(0, Enrollment::count());

        $this->post(route('logout'));
        $this->post(route('checkout.promo', $plan->slug), ['promo_code' => 'PROMO-UNKNOWN1'])
            ->assertRedirect(route('login'));
    }

    public function test_a_promo_access_creates_no_referral_commission(): void
    {
        $plan = $this->makePlan();
        $promo = PromoCode::create(['code' => 'PROMO-NOREF123', 'plan_id' => $plan->id]);
        $referrer = User::factory()->create();
        $client = User::factory()->create();
        app(ReferralService::class)->claim($client, $referrer->referral_code);

        $this->signIn($client);
        $this->post(route('checkout.promo', $plan->slug), ['promo_code' => $promo->code])->assertRedirect(route('dashboard'));

        $this->assertSame(0, ReferralCommission::count());
    }

    public function test_checkout_page_shows_the_promo_code_form_for_members(): void
    {
        $plan = $this->makePlan();
        $client = User::factory()->create();
        $this->signIn($client);

        $this->get(route('forfait', $plan->slug))
            ->assertOk()
            ->assertSee('Vous avez un code promo ?')
            ->assertSee(route('checkout.promo', $plan->slug), false);
    }
}
