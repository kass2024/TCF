<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SingleDeviceTest extends TestCase
{
    use RefreshDatabase;

    protected bool $autoBindDevice = false;

    public function test_a_second_device_is_disconnected_from_the_account(): void
    {
        $user = User::factory()->create([
            'active_session_id' => 'session-from-another-device',
        ]);

        $this->actingAs($user);

        $response = $this->get('/mon-compte');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_first_session_is_adopted_when_no_device_is_bound(): void
    {
        $user = User::factory()->create(['active_session_id' => null]);

        $this->actingAs($user)->get('/mon-compte')->assertOk();

        $this->assertNotNull($user->fresh()->active_session_id);
        $this->assertSame(session()->getId(), $user->fresh()->active_session_id);
    }

    public function test_the_api_returns_401_when_the_account_is_used_elsewhere(): void
    {
        $user = User::factory()->create([
            'active_session_id' => 'session-from-another-device',
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/me')
            ->assertStatus(401)
            ->assertJsonPath('code', 'session_conflict');

        $this->assertGuest();
    }
}
