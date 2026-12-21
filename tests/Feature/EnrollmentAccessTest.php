<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_cannot_open_a_test(): void
    {
        $test = $this->makeTest();

        $this->get(route('tests.show', $test->slug))->assertRedirect(route('login'));
    }

    public function test_a_member_without_an_enrollment_is_redirected_to_the_dashboard(): void
    {
        $user = User::factory()->create();
        $test = $this->makeTest();

        $this->actingAs($user)
            ->get(route('tests.show', $test->slug))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('access');
    }

    public function test_the_api_requires_an_active_enrollment(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/tests')
            ->assertForbidden()
            ->assertJsonPath('code', 'enrollment_required');
    }

    public function test_an_active_enrollment_opens_the_tests(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeTest();

        $this->actingAs($user)->get(route('tests.show', $test->slug))->assertOk();
        $this->actingAs($user)->getJson('/api/v1/tests')->assertOk();
    }

    public function test_a_paid_enrollment_opens_the_full_bank_and_an_expired_one_closes_it(): void
    {
        $candidate = User::factory()->create();
        $includedPlan = $this->makePlan();
        $enrollment = $this->enroll($candidate, $includedPlan, ['expires_at' => now()->addDay()]);
        $restricted = $this->makeTest(['title' => 'Série du forfait sélectionné', 'restricted_to_plans' => true, 'sort' => 1]);
        $restricted->plans()->attach($includedPlan);
        $shared = $this->makeTest(['title' => 'Série commune', 'sort' => 0]);

        $this->actingAs($candidate)->get(route('dashboard'))->assertOk()
            ->assertSee($shared->title)->assertSee($restricted->title);
        $this->get(route('member.tests'))->assertOk()
            ->assertSee($shared->title)->assertSee($restricted->title);
        $this->getJson(route('api.tests.index'))->assertOk()
            ->assertJsonCount(2, 'data');
        $this->get(route('tests.show', $restricted->slug))->assertOk();
        $attemptId = $this->postJson(route('api.attempts.store', $restricted->slug))
            ->assertCreated()->json('data.id');
        $this->assertDatabaseHas('attempts', ['id' => $attemptId, 'enrollment_id' => $enrollment->id]);

        $enrollment->update(['expires_at' => now()->subMinute()]);
        $this->get(route('tests.show', $restricted->slug))->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('access');
        $this->getJson(route('api.tests.index'))->assertForbidden()
            ->assertJsonPath('code', 'enrollment_required');
    }

    public function test_an_unpaid_account_only_sees_and_accesses_trial_series(): void
    {
        $candidate = User::factory()->create();
        $this->enroll($candidate, null, [
            'payment_provider' => 'dodo',
            'payment_status' => 'pending',
        ]);
        $trial = $this->makeTest([
            'slug' => 'comprehension-orale-1',
            'title' => 'Essai oral gratuit',
            'skill' => 'listening',
            'sort' => 0,
        ]);
        $paid = $this->makeTest(['title' => 'Série payante complète', 'sort' => 1]);

        $this->actingAs($candidate)->get(route('dashboard'))->assertOk()
            ->assertSee($trial->title)->assertDontSee($paid->title);
        $this->get(route('member.tests'))->assertOk()
            ->assertSee($trial->title)->assertDontSee($paid->title)
            ->assertSee(route('listening.test', ['series' => '1']), false);
        $this->get(route('tests.show', $paid->slug))->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('access');
        $this->getJson(route('api.tests.index'))->assertForbidden()
            ->assertJsonPath('code', 'enrollment_required');
        $this->get(route('listening.test', ['series' => '1']))->assertOk()->assertSee($trial->title);
    }

    public function test_an_expired_enrollment_does_not_open_the_tests(): void
    {
        $user = User::factory()->create();
        $this->enroll($user, null, [
            'starts_at' => now()->subDays(40),
            'expires_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/tests')
            ->assertForbidden();
    }

    public function test_an_administrator_has_access_without_an_enrollment(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->getJson('/api/v1/tests')->assertOk();
    }

    public function test_a_cancelled_enrollment_does_not_open_the_tests(): void
    {
        $user = User::factory()->create();
        $this->enroll($user, null, ['status' => Enrollment::STATUS_CANCELLED]);

        $this->actingAs($user)->getJson('/api/v1/tests')->assertForbidden();
    }
}
