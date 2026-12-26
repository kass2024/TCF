<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_disable_and_reactivate_a_client_account(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $this->signIn($student);
        $sessionId = $student->active_session_id;
        $this->assertNotNull($sessionId);

        $this->signIn($admin);
        $this->patch(route('admin.customers.update', $student), ['action' => 'disable'])->assertRedirect();

        $student->refresh();
        $this->assertNotNull($student->disabled_at);
        $this->assertNull($student->active_session_id);
        $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);

        $this->patch(route('admin.customers.update', $student), ['action' => 'enable'])->assertRedirect();

        $this->assertNull($student->refresh()->disabled_at);
    }

    public function test_a_disabled_client_cannot_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'Password1234']);
        $this->disable($user);

        $this->from('/connexion')->post('/connexion', [
            'email' => $user->email,
            'password' => 'Password1234',
        ])->assertRedirect('/connexion')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_disabled_client_active_session_is_ended(): void
    {
        $user = User::factory()->create();
        $this->signIn($user);
        $this->disable($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_disabled_client_cannot_use_the_api(): void
    {
        $user = User::factory()->create();
        $this->signIn($user);
        $this->disable($user);

        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJson(['code' => 'account_disabled']);
    }

    public function test_a_student_cannot_manage_client_accounts(): void
    {
        $student = User::factory()->create();
        $other = User::factory()->create();

        $this->signIn($student);
        $this->patch(route('admin.customers.update', $other), ['action' => 'disable'])->assertForbidden();
        $this->delete(route('admin.customers.destroy', $other))->assertForbidden();

        $this->assertNull($other->refresh()->disabled_at);
        $this->assertDatabaseHas('users', ['id' => $other->id]);
    }

    public function test_an_admin_cannot_manage_another_admin_account(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $this->signIn($admin);

        $this->patch(route('admin.customers.update', $otherAdmin), ['action' => 'disable'])->assertNotFound();
        $this->delete(route('admin.customers.destroy', $otherAdmin))->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id, 'disabled_at' => null]);
    }

    public function test_an_admin_can_delete_a_client_without_active_paid_access(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $plan = $this->makePlan();
        $enrollment = $this->enroll($student, $plan, [
            'status' => Enrollment::STATUS_ACTIVE,
            'expires_at' => now()->subDay(),
            'payment_provider' => 'stripe',
            'payment_status' => 'paid',
        ]);
        $attempt = Attempt::create([
            'user_id' => $student->id,
            'test_id' => $this->makeTest()->id,
            'status' => Attempt::STATUS_SUBMITTED,
            'started_at' => now()->subHour(),
        ]);

        $this->signIn($admin);
        $this->delete(route('admin.customers.destroy', $student))->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
        $this->assertDatabaseMissing('enrollments', ['id' => $enrollment->id]);
        $this->assertDatabaseMissing('attempts', ['id' => $attempt->id]);
    }

    public function test_an_admin_cannot_delete_a_client_with_a_paid_plan_that_has_remaining_days(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $plan = $this->makePlan();
        $enrollment = $this->enroll($student, $plan, [
            'status' => Enrollment::STATUS_ACTIVE,
            'expires_at' => now()->addDays(20),
            'payment_provider' => 'stripe',
            'payment_status' => 'paid',
        ]);

        $this->signIn($admin);
        $this->delete(route('admin.customers.destroy', $student))
            ->assertRedirect()
            ->assertSessionHasErrors('customer');

        $this->assertDatabaseHas('users', ['id' => $student->id]);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);
    }

    public function test_the_customers_page_shows_account_actions_and_a_disabled_filter(): void
    {
        $admin = User::factory()->admin()->create();
        $active = User::factory()->create(['name' => 'Client Actif']);
        $this->enroll($active, null, [
            'expires_at' => now()->addDays(10),
            'payment_provider' => 'stripe',
            'payment_status' => 'paid',
        ]);
        $disabled = User::factory()->create(['name' => 'Client Désactivé']);
        $this->disable($disabled);

        $this->signIn($admin);
        $this->get(route('admin.customers'))
            ->assertOk()
            ->assertSee('Actions')
            ->assertSee('Désactiver le compte')
            ->assertSee('Supprimer le compte')
            ->assertSee('Forfait payé encore actif : suppression impossible')
            ->assertSee('Compte désactivé');

        $this->get(route('admin.customers', ['access' => 'disabled']))
            ->assertOk()
            ->assertSee('Client Désactivé')
            ->assertDontSee('Client Actif');
    }

    private function disable(User $user): void
    {
        $user->forceFill(['disabled_at' => now()])->save();
    }
}
