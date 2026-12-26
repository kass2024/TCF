<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SingleDeviceTest extends TestCase
{
    use RefreshDatabase;

    protected bool $autoBindDevice = false;

    public function test_two_devices_are_allowed_and_the_third_is_blocked(): void
    {
        $user = User::factory()->create(['active_session_id' => $this->sid('device1')]);
        UserDevice::create([
            'user_id' => $user->id,
            'session_id' => $this->sid('device1'),
            'device_label' => 'Chrome · Windows',
            'last_seen_at' => now(),
        ]);

        $this->useSession($this->sid('device2'));
        $this->actingAs($user)->get('/mon-compte')->assertOk();
        $this->assertSame(2, UserDevice::where('user_id', $user->id)->count());

        $this->useSession($this->sid('device3'));
        $this->get('/mon-compte')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(2, UserDevice::where('user_id', $user->id)->count());
    }

    public function test_admin_accounts_are_not_limited_by_device_count(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Password1234']);
        foreach ([$this->sid('device1'), $this->sid('device2')] as $sessionId) {
            UserDevice::create([
                'user_id' => $admin->id,
                'session_id' => $sessionId,
                'device_label' => 'Chrome · Windows',
                'last_seen_at' => now(),
            ]);
        }

        $this->useSession($this->sid('device3'));
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->assertSame(3, UserDevice::where('user_id', $admin->id)->count());

        auth()->logout();
        $this->useSession($this->sid('device4'));
        $this->post('/admin/connexion', [
            'email' => $admin->email,
            'password' => 'Password1234',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertSame(4, UserDevice::where('user_id', $admin->id)->count());
    }

    public function test_login_is_refused_when_two_devices_are_already_bound(): void
    {
        $user = User::factory()->create(['password' => 'Password1234']);
        foreach ([$this->sid('device1'), $this->sid('device2')] as $sessionId) {
            UserDevice::create([
                'user_id' => $user->id,
                'session_id' => $sessionId,
                'device_label' => 'Chrome · Windows',
                'last_seen_at' => now(),
            ]);
        }

        $this->from('/connexion')->post('/connexion', [
            'email' => $user->email,
            'password' => 'Password1234',
        ])->assertRedirect('/connexion')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logging_out_releases_a_device_slot(): void
    {
        $user = User::factory()->create();
        $this->useSession($this->sid('device1'));
        $this->actingAs($user)->get('/mon-compte')->assertOk();
        $this->assertSame(1, UserDevice::count());

        $this->post('/deconnexion')->assertRedirect(route('home'));
        $this->assertSame(0, UserDevice::count());
        $this->assertNull($user->refresh()->active_session_id);
    }

    public function test_a_member_can_revoke_another_connected_device(): void
    {
        $user = User::factory()->create(['active_session_id' => $this->sid('device1')]);
        UserDevice::create([
            'user_id' => $user->id,
            'session_id' => $this->sid('device1'),
            'device_label' => 'Chrome · Windows',
            'last_seen_at' => now(),
        ]);
        $other = UserDevice::create([
            'user_id' => $user->id,
            'session_id' => $this->sid('device2'),
            'device_label' => 'Safari · iPhone',
            'last_seen_at' => now(),
        ]);

        $this->useSession($this->sid('device1'));
        $this->actingAs($user);

        $this->get(route('member.account'))
            ->assertOk()
            ->assertSee('Appareils connectés')
            ->assertSee('Safari · iPhone');

        $this->delete(route('member.account.devices.destroy', $other))->assertRedirect(route('member.account'));
        $this->assertDatabaseMissing('user_devices', ['id' => $other->id]);
        $this->assertSame(1, UserDevice::where('user_id', $user->id)->count());
    }

    public function test_the_first_session_is_adopted_when_no_device_is_bound(): void
    {
        $user = User::factory()->create(['active_session_id' => null]);

        $this->actingAs($user)->get('/mon-compte')->assertOk();

        $this->assertNotNull($user->fresh()->active_session_id);
        $this->assertSame(session()->getId(), $user->fresh()->active_session_id);
        $this->assertSame(1, UserDevice::where('user_id', $user->id)->count());
    }

    public function test_the_api_returns_401_when_the_two_device_limit_is_reached(): void
    {
        $user = User::factory()->create();
        foreach ([$this->sid('device1'), $this->sid('device2')] as $sessionId) {
            UserDevice::create([
                'user_id' => $user->id,
                'session_id' => $sessionId,
                'device_label' => 'Chrome · Windows',
                'last_seen_at' => now(),
            ]);
        }

        $this->useSession($this->sid('device3'));
        $this->actingAs($user)
            ->getJson('/api/v1/me')
            ->assertStatus(401)
            ->assertJsonPath('code', 'session_conflict');

        $this->assertGuest();
    }

    private function useSession(string $id): void
    {
        $session = $this->app['session']->driver();
        $session->setId($id);
        $this->withCookie(config('session.cookie'), $id);
        $this->withCredentials();
    }

    private function sid(string $suffix): string
    {
        return str_pad($suffix, 40, '0');
    }
}
