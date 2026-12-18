<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_sign_in_and_the_session_is_bound_to_the_account(): void
    {
        $user = User::factory()->create(['password' => 'Password1234']);

        $this->post('/connexion', [
            'email' => $user->email,
            'password' => 'Password1234',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->active_session_id);
    }

    public function test_the_admin_login_is_separate_and_preserves_an_admin_destination(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Password1234']);

        $this->get(route('admin.settings'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()->assertSee('Connexion administrateur')
            ->assertSee(route('admin.login.store'), false);

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'Password1234',
        ])->assertRedirect(route('admin.settings'));
        $this->assertAuthenticatedAs($admin);
        $this->withCookie(config('session.cookie'), $admin->fresh()->active_session_id);
        $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_admins_who_use_the_member_login_are_sent_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Password1234']);

        $this->withSession(['url.intended' => route('dashboard')])->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'Password1234',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_a_signed_in_candidate_can_switch_accounts_at_the_admin_login(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('admin.login'))->assertOk()
            ->assertSee('Changer de compte')->assertDontSee('Accéder au tableau de bord');
        $this->post(route('logout', ['vers' => 'administration']))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_student_credentials_do_not_open_an_admin_session(): void
    {
        $student = User::factory()->create(['password' => 'Password1234']);

        $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => $student->email,
            'password' => 'Password1234',
        ])->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = User::factory()->create(['password' => 'Password1234']);

        $this->post('/connexion', [
            'email' => $user->email,
            'password' => 'WrongPassword1',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_releases_the_device_binding(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->post('/deconnexion')->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNull($user->fresh()->active_session_id);
    }
}
