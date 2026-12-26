<?php

namespace Tests\Feature;

use App\Models\Referral;
use App\Models\ReferralClick;
use App\Models\ReferralCommission;
use App\Models\ReferralSetting;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\Referrals\ReferralService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_receive_a_unique_referral_code(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->assertNotEmpty($first->referral_code);
        $this->assertNotEmpty($second->referral_code);
        $this->assertNotSame($first->referral_code, $second->referral_code);
    }

    public function test_a_referral_link_records_a_click_and_sets_a_cookie(): void
    {
        $referrer = User::factory()->create();

        $response = $this->get(route('home', ['ref' => $referrer->referral_code]));

        $response->assertOk();
        $response->assertCookie('referral_code', $referrer->referral_code);
        $this->assertDatabaseHas('referral_clicks', [
            'referrer_id' => $referrer->id,
            'code' => $referrer->referral_code,
        ]);
    }

    public function test_the_referral_link_opens_registration_with_the_code_prefilled(): void
    {
        $referrer = User::factory()->create();
        $link = app(ReferralService::class)->linkFor($referrer);

        $this->assertSame(route('registration', ['ref' => $referrer->referral_code]), $link);

        $response = $this->get($link);

        $response->assertOk()
            ->assertCookie('referral_code', $referrer->referral_code)
            ->assertSee('Créer un compte')
            ->assertSee('value="'.$referrer->referral_code.'"', false);
        $this->assertDatabaseHas('referral_clicks', [
            'referrer_id' => $referrer->id,
            'code' => $referrer->referral_code,
        ]);
    }

    public function test_a_click_from_the_referrer_is_ignored(): void
    {
        $referrer = User::factory()->create();
        $this->signIn($referrer);

        $this->get(route('home', ['ref' => $referrer->referral_code]))->assertOk();

        $this->assertSame(0, ReferralClick::count());
        $this->assertSame(0, Referral::count());
    }

    public function test_registration_with_a_referral_code_creates_a_referral(): void
    {
        $referrer = User::factory()->create();

        $this->post('/inscription', [
            'name' => 'Amina Diallo',
            'email' => 'amina@example.com',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
            'terms' => '1',
            'referral_code' => strtolower($referrer->referral_code),
        ])->assertRedirect(route('dashboard'));

        $referred = User::where('email', 'amina@example.com')->firstOrFail();
        $this->assertDatabaseHas('referrals', [
            'referrer_id' => $referrer->id,
            'referred_user_id' => $referred->id,
            'code' => $referrer->referral_code,
            'status' => Referral::STATUS_PENDING,
        ]);
    }

    public function test_an_unknown_referral_code_does_not_block_registration(): void
    {
        $this->post('/inscription', [
            'name' => 'Amina Diallo',
            'email' => 'amina@example.com',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
            'terms' => '1',
            'referral_code' => 'INCONNU1',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame(0, Referral::count());
    }

    public function test_self_referral_is_rejected(): void
    {
        $user = User::factory()->create();

        $referral = app(ReferralService::class)->claim($user, $user->referral_code);

        $this->assertNull($referral);
        $this->assertSame(0, Referral::count());
    }

    public function test_an_existing_member_can_be_attributed_before_their_first_purchase(): void
    {
        $referrer = User::factory()->create();
        $member = User::factory()->create();
        $this->signIn($member);

        $this->get(route('home', ['ref' => $referrer->referral_code]))->assertOk();

        $this->assertDatabaseHas('referrals', [
            'referrer_id' => $referrer->id,
            'referred_user_id' => $member->id,
        ]);
    }

    public function test_a_member_with_a_paid_enrollment_is_not_attributed(): void
    {
        $referrer = User::factory()->create();
        $member = $this->enrolledUser();
        $this->signIn($member);

        $this->get(route('home', ['ref' => $referrer->referral_code]))->assertOk();

        $this->assertSame(0, Referral::count());
    }

    public function test_a_paid_enrollment_creates_a_referral_commission(): void
    {
        $referrer = User::factory()->create();
        $buyer = User::factory()->create();
        app(ReferralService::class)->claim($buyer, $referrer->referral_code);

        $plan = $this->makePlan(['price_cents' => 10000, 'currency' => 'cad']);
        $enrollments = app(EnrollmentService::class);
        $enrollment = $enrollments->startPending($buyer, $plan, 'stripe', ['payment_mode' => 'test']);
        $enrollment->forceFill(['stripe_checkout_session_id' => 'cs_ref_paid'])->save();

        $enrollments->activateFromCheckoutSession([
            'id' => 'cs_ref_paid',
            'payment_status' => 'paid',
            'amount_total' => 10000,
            'currency' => 'cad',
            'payment_intent' => 'pi_ref_paid',
        ]);

        $commission = ReferralCommission::where('enrollment_id', $enrollment->id)->first();
        $this->assertNotNull($commission);
        $this->assertSame($referrer->id, $commission->referrer_id);
        $this->assertSame(2000, $commission->amount_minor);
        $this->assertSame('cad', $commission->currency);
        $this->assertSame(ReferralCommission::STATUS_PENDING, $commission->status);
        $this->assertSame(Referral::STATUS_QUALIFIED, Referral::firstOrFail()->status);
    }

    public function test_settling_the_same_payment_twice_does_not_duplicate_the_commission(): void
    {
        $referrer = User::factory()->create();
        $buyer = User::factory()->create();
        app(ReferralService::class)->claim($buyer, $referrer->referral_code);
        $plan = $this->makePlan(['price_cents' => 10000, 'currency' => 'cad']);
        $enrollments = app(EnrollmentService::class);
        $enrollment = $enrollments->startPending($buyer, $plan, 'stripe', ['payment_mode' => 'test']);
        $enrollment->forceFill(['stripe_checkout_session_id' => 'cs_ref_once'])->save();

        $session = [
            'id' => 'cs_ref_once',
            'payment_status' => 'paid',
            'amount_total' => 10000,
            'currency' => 'cad',
            'payment_intent' => 'pi_ref_once',
        ];
        $enrollments->activateFromCheckoutSession($session);
        $enrollments->activateFromCheckoutSession($session);
        app(ReferralService::class)->rewardForEnrollment($enrollment->refresh());

        $this->assertSame(1, ReferralCommission::count());
    }

    public function test_only_the_first_purchase_earns_a_commission_by_default(): void
    {
        $referrer = User::factory()->create();
        $buyer = User::factory()->create();
        $service = app(ReferralService::class);
        $service->claim($buyer, $referrer->referral_code);
        $enrollments = app(EnrollmentService::class);

        $first = $enrollments->startPending($buyer, $this->makePlan(['price_cents' => 5000]), 'stripe', ['payment_mode' => 'test']);
        $first->forceFill(['stripe_checkout_session_id' => 'cs_first', 'stripe_payment_intent_id' => 'pi_first'])->save();
        $enrollments->activateFromCheckoutSession([
            'id' => 'cs_first',
            'payment_status' => 'paid',
            'amount_total' => 5000,
            'currency' => 'cad',
            'payment_intent' => 'pi_first',
        ]);

        $second = $enrollments->startPending($buyer, $this->makePlan(['price_cents' => 8000]), 'stripe', ['payment_mode' => 'test']);
        $second->forceFill(['stripe_checkout_session_id' => 'cs_second'])->save();
        $enrollments->activateFromCheckoutSession([
            'id' => 'cs_second',
            'payment_status' => 'paid',
            'amount_total' => 8000,
            'currency' => 'cad',
            'payment_intent' => 'pi_second',
        ]);

        $this->assertSame(1, ReferralCommission::count());
        $this->assertDatabaseHas('referral_commissions', ['enrollment_id' => $first->id]);
    }

    public function test_a_full_refund_cancels_the_commission(): void
    {
        [$commission, $enrollment] = $this->paidReferralCommission(10000);

        app(EnrollmentService::class)->refundByPaymentIntent('pi_ref_refund', 10000, 'cad');

        $commission->refresh();
        $this->assertSame(ReferralCommission::STATUS_CANCELLED, $commission->status);
        $this->assertSame(0, $commission->amount_minor);
        $this->assertSame('refunded', $enrollment->refresh()->payment_status);
    }

    public function test_a_partial_refund_reduces_the_commission(): void
    {
        [$commission] = $this->paidReferralCommission(10000);

        app(EnrollmentService::class)->refundByPaymentIntent('pi_ref_refund', 4000, 'cad');

        $commission->refresh();
        $this->assertSame(ReferralCommission::STATUS_PENDING, $commission->status);
        $this->assertSame(6000, $commission->base_amount_minor);
        $this->assertSame(1200, $commission->amount_minor);
    }

    public function test_pending_commissions_are_approved_after_the_hold_period(): void
    {
        [$commission] = $this->paidReferralCommission(10000);
        $this->assertSame(ReferralCommission::STATUS_PENDING, $commission->status);

        $this->travel(15)->days();

        $this->artisan('referrals:approve')->assertSuccessful();

        $commission->refresh();
        $this->assertSame(ReferralCommission::STATUS_APPROVED, $commission->status);
        $this->assertNotNull($commission->approved_at);
    }

    public function test_the_program_can_be_disabled(): void
    {
        ReferralSetting::updateOrCreate(['id' => ReferralSetting::CURRENT], ['enabled' => false]);
        $referrer = User::factory()->create();
        $buyer = User::factory()->create();

        $this->assertNull(app(ReferralService::class)->claim($buyer, $referrer->referral_code));

        $this->get(route('home', ['ref' => $referrer->referral_code]))->assertOk();
        $this->assertSame(0, ReferralClick::count());
    }

    public function test_a_member_can_view_their_referral_dashboard(): void
    {
        $referrer = User::factory()->create();
        $this->signIn($referrer);

        $this->get(route('member.referrals'))
            ->assertOk()
            ->assertSee($referrer->referral_code)
            ->assertSee(route('registration', ['ref' => $referrer->referral_code]), false)
            ->assertSee('Lien copié dans le presse-papiers', false)
            ->assertSee('Parrainage');
    }

    public function test_an_admin_can_update_referral_settings(): void
    {
        $admin = User::factory()->admin()->create();
        $this->signIn($admin);

        $this->patch(route('admin.referrals.settings'), [
            'enabled' => '1',
            'first_purchase_only' => '1',
            'commission_percent' => '25',
            'hold_days' => '7',
            'cookie_days' => '60',
        ])->assertRedirect(route('admin.referrals'));

        $settings = ReferralSetting::find(ReferralSetting::CURRENT);
        $this->assertSame(25.0, $settings->commission_percent);
        $this->assertSame(7, $settings->hold_days);
        $this->assertSame(60, $settings->cookie_days);
        $this->assertTrue($settings->enabled);
    }

    public function test_an_admin_can_mark_a_commission_as_paid(): void
    {
        [$commission] = $this->paidReferralCommission(10000);
        $admin = User::factory()->admin()->create();
        $this->signIn($admin);

        $this->patch(route('admin.referrals.commissions.update', $commission), [
            'action' => 'pay',
        ])->assertRedirect();

        $commission->refresh();
        $this->assertSame(ReferralCommission::STATUS_PAID, $commission->status);
        $this->assertNotNull($commission->paid_at);
    }

    private function paidReferralCommission(int $priceCents): array
    {
        $referrer = User::factory()->create();
        $buyer = User::factory()->create();
        app(ReferralService::class)->claim($buyer, $referrer->referral_code);
        $plan = $this->makePlan(['price_cents' => $priceCents, 'currency' => 'cad']);
        $enrollments = app(EnrollmentService::class);
        $enrollment = $enrollments->startPending($buyer, $plan, 'stripe', ['payment_mode' => 'test']);
        $enrollment->forceFill(['stripe_checkout_session_id' => 'cs_ref_refund'])->save();
        $enrollments->activateFromCheckoutSession([
            'id' => 'cs_ref_refund',
            'payment_status' => 'paid',
            'amount_total' => $priceCents,
            'currency' => 'cad',
            'payment_intent' => 'pi_ref_refund',
        ]);

        return [
            ReferralCommission::where('enrollment_id', $enrollment->id)->firstOrFail(),
            $enrollment->refresh(),
        ];
    }
}
