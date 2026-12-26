<?php

namespace Tests\Feature;

use App\Models\Enrollment;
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

    public function test_an_existing_member_who_registered_without_a_code_remains_a_platform_customer(): void
    {
        $referrer = User::factory()->create();
        $member = User::factory()->create();
        $this->signIn($member);

        $this->get(route('home', ['ref' => $referrer->referral_code]))->assertOk();

        $this->assertDatabaseMissing('referrals', ['referred_user_id' => $member->id]);
        $this->assertTrue($member->isPlatformCustomer());

        $this->settleStripePayment($member, 10000, 'cs_platform_member');
        $this->assertSame(0, ReferralCommission::count());
    }

    public function test_a_registration_without_a_referral_code_is_a_platform_customer_without_commission(): void
    {
        $this->post('/inscription', [
            'name' => 'Amina Diallo',
            'email' => 'amina.platform@example.com',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
            'terms' => '1',
        ])->assertRedirect(route('dashboard'));

        $member = User::where('email', 'amina.platform@example.com')->firstOrFail();
        $this->assertTrue($member->isPlatformCustomer());
        $this->assertSame(0, Referral::count());

        $this->settleStripePayment($member, 10000, 'cs_platform_guest');
        $this->assertSame(0, ReferralCommission::count());
    }

    public function test_a_platform_customer_can_share_their_link_and_earn_commissions(): void
    {
        $platform = User::factory()->create();
        $this->assertTrue($platform->isPlatformCustomer());

        $link = app(ReferralService::class)->linkFor($platform);
        $this->assertSame(route('registration', ['ref' => $platform->referral_code]), $link);
        $this->get($link)->assertOk()->assertSee('value="'.$platform->referral_code.'"', false);

        $buyer = User::factory()->create();
        app(ReferralService::class)->claim($buyer, $platform->referral_code);
        $enrollment = $this->settleStripePayment($buyer, 10000, 'cs_platform_referrer');

        $commission = ReferralCommission::where('enrollment_id', $enrollment->id)
            ->where('referrer_id', $platform->id)->first();
        $this->assertNotNull($commission);
        $this->assertSame(1, $commission->level);
        $this->assertSame(2000, $commission->amount_minor);

        $this->signIn($platform);
        $this->get(route('member.referrals'))
            ->assertOk()
            ->assertSee(route('registration', ['ref' => $platform->referral_code]), false)
            ->assertSee('20,00 CAD');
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
            'tree_enabled' => '1',
            'tree_depth' => '4',
            'tree_percent' => '7.5',
            'commission_percent' => '25',
            'hold_days' => '7',
            'cookie_days' => '60',
        ])->assertRedirect(route('admin.referrals'));

        $settings = ReferralSetting::find(ReferralSetting::CURRENT);
        $this->assertSame(25.0, $settings->commission_percent);
        $this->assertSame(4, $settings->tree_depth);
        $this->assertSame(7.5, $settings->tree_percent);
        $this->assertTrue($settings->tree_enabled);
        $this->assertSame(7, $settings->hold_days);
        $this->assertSame(60, $settings->cookie_days);
        $this->assertTrue($settings->enabled);
    }

    public function test_tree_mode_pays_direct_and_upline_referrers(): void
    {
        [$root, $middle, $buyer, $enrollment] = $this->treeCheckout(10000);

        $commissions = ReferralCommission::where('enrollment_id', $enrollment->id)
            ->orderBy('level')->get();

        $this->assertCount(2, $commissions);

        $direct = $commissions->firstWhere('level', 1);
        $this->assertSame($middle->id, $direct->referrer_id);
        $this->assertSame(2000, $direct->amount_minor);
        $this->assertSame(20.0, $direct->commission_percent);

        $upline = $commissions->firstWhere('level', 2);
        $this->assertSame($root->id, $upline->referrer_id);
        $this->assertSame(500, $upline->amount_minor);
        $this->assertSame(5.0, $upline->commission_percent);
        $this->assertSame($buyer->id, $upline->referred_user_id);
        $this->assertSame('cad', $upline->currency);
    }

    public function test_tree_mode_respects_the_configured_depth(): void
    {
        ReferralSetting::updateOrCreate(
            ['id' => ReferralSetting::CURRENT],
            ['tree_enabled' => true, 'tree_depth' => 2, 'tree_percent' => 5],
        );

        $root = User::factory()->create();
        $levelTwo = User::factory()->create();
        $levelOne = User::factory()->create();
        $buyer = User::factory()->create();
        $service = app(ReferralService::class);
        $service->claim($levelTwo, $root->referral_code);
        $service->claim($levelOne, $levelTwo->referral_code);
        $service->claim($buyer, $levelOne->referral_code);

        $enrollment = $this->settleStripePayment($buyer, 10000, 'cs_tree_depth');
        $commissions = ReferralCommission::where('enrollment_id', $enrollment->id)->get();

        $this->assertCount(2, $commissions);
        $this->assertDatabaseHas('referral_commissions', ['enrollment_id' => $enrollment->id, 'referrer_id' => $levelOne->id, 'level' => 1]);
        $this->assertDatabaseHas('referral_commissions', ['enrollment_id' => $enrollment->id, 'referrer_id' => $levelTwo->id, 'level' => 2]);
        $this->assertDatabaseMissing('referral_commissions', ['enrollment_id' => $enrollment->id, 'referrer_id' => $root->id]);
    }

    public function test_unlimited_tree_depth_pays_every_referrer_in_the_chain(): void
    {
        $root = User::factory()->create();
        $chain = [$root];
        $previous = $root;
        $service = app(ReferralService::class);

        for ($index = 2; $index <= 6; $index++) {
            $member = User::factory()->create();
            $service->claim($member, $previous->referral_code);
            $chain[] = $member;
            $previous = $member;
        }

        $buyer = User::factory()->create();
        $service->claim($buyer, $previous->referral_code);

        $enrollment = $this->settleStripePayment($buyer, 10000, 'cs_tree_unlimited');
        $commissions = ReferralCommission::where('enrollment_id', $enrollment->id)->orderBy('level')->get();

        $this->assertCount(6, $commissions);
        $this->assertSame($previous->id, $commissions->firstWhere('level', 1)->referrer_id);
        $this->assertSame(2000, $commissions->firstWhere('level', 1)->amount_minor);
        $rootCommission = $commissions->firstWhere('level', 6);
        $this->assertNotNull($rootCommission);
        $this->assertSame($root->id, $rootCommission->referrer_id);
        $this->assertSame(500, $rootCommission->amount_minor);
        $this->assertSame(5.0, $rootCommission->commission_percent);
    }

    public function test_disabling_tree_mode_only_pays_the_direct_referrer(): void
    {
        ReferralSetting::updateOrCreate(
            ['id' => ReferralSetting::CURRENT],
            ['tree_enabled' => false],
        );

        [$root, $middle, $buyer, $enrollment] = $this->treeCheckout(10000);
        $commissions = ReferralCommission::where('enrollment_id', $enrollment->id)->get();

        $this->assertCount(1, $commissions);
        $this->assertSame($middle->id, $commissions->first()->referrer_id);
        $this->assertSame(1, $commissions->first()->level);
        $this->assertDatabaseMissing('referral_commissions', ['enrollment_id' => $enrollment->id, 'referrer_id' => $root->id]);
    }

    public function test_a_full_refund_cancels_all_tree_commissions(): void
    {
        [$root, $middle, $buyer, $enrollment] = $this->treeCheckout(10000);

        app(EnrollmentService::class)->refundByPaymentIntent('pi_ref_refund', 10000, 'cad');

        $commissions = ReferralCommission::where('enrollment_id', $enrollment->id)->get();
        $this->assertCount(2, $commissions);
        foreach ($commissions as $commission) {
            $this->assertSame(ReferralCommission::STATUS_CANCELLED, $commission->status);
            $this->assertSame(0, $commission->amount_minor);
        }
        $this->assertSame(2, $commissions->pluck('referrer_id')->unique()->count());
    }

    public function test_a_partial_refund_reduces_all_tree_commissions(): void
    {
        [$root, $middle, $buyer, $enrollment] = $this->treeCheckout(10000);

        app(EnrollmentService::class)->refundByPaymentIntent('pi_ref_refund', 4000, 'cad');

        $direct = ReferralCommission::where('enrollment_id', $enrollment->id)->where('level', 1)->firstOrFail();
        $upline = ReferralCommission::where('enrollment_id', $enrollment->id)->where('level', 2)->firstOrFail();

        $this->assertSame($middle->id, $direct->referrer_id);
        $this->assertSame(1200, $direct->amount_minor);
        $this->assertSame(6000, $direct->base_amount_minor);
        $this->assertSame($root->id, $upline->referrer_id);
        $this->assertSame(300, $upline->amount_minor);
        $this->assertSame(6000, $upline->base_amount_minor);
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

    private function treeCheckout(int $priceCents): array
    {
        $root = User::factory()->create();
        $middle = User::factory()->create();
        $buyer = User::factory()->create();
        $service = app(ReferralService::class);
        $service->claim($middle, $root->referral_code);
        $service->claim($buyer, $middle->referral_code);

        return [$root, $middle, $buyer, $this->settleStripePayment($buyer, $priceCents, 'cs_tree_checkout')];
    }

    private function settleStripePayment(User $buyer, int $priceCents, string $sessionId): Enrollment
    {
        $plan = $this->makePlan(['price_cents' => $priceCents, 'currency' => 'cad']);
        $enrollments = app(EnrollmentService::class);
        $enrollment = $enrollments->startPending($buyer, $plan, 'stripe', ['payment_mode' => 'test']);
        $enrollment->forceFill(['stripe_checkout_session_id' => $sessionId])->save();
        $enrollments->activateFromCheckoutSession([
            'id' => $sessionId,
            'payment_status' => 'paid',
            'amount_total' => $priceCents,
            'currency' => 'cad',
            'payment_intent' => 'pi_ref_refund',
        ]);

        return $enrollment->refresh();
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
