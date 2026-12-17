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
