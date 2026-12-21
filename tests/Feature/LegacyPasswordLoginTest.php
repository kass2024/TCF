<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LegacyPasswordLoginTest extends TestCase
{
    use RefreshDatabase;

    private function storePassword(User $user, string $stored): void
    {
        DB::table('users')->where('id', $user->id)->update(['password' => $stored]);
    }

    private function portableHash(string $password): string
    {
        $itoa64 = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $salt = 'abcdefgh';
        $count = 1 << 13;
        $digest = md5($salt.$password, true);
        do {
            $digest = md5($digest.$password, true);
        } while (--$count);

        $output = '';
        $i = 0;
        do {
            $value = ord($digest[$i++]);
            $output .= $itoa64[$value & 0x3f];
            if ($i < 16) {
                $value |= ord($digest[$i]) << 8;
            }
            $output .= $itoa64[($value >> 6) & 0x3f];
            if ($i++ >= 16) {
                break;
            }
            if ($i < 16) {
                $value |= ord($digest[$i]) << 16;
            }
            $output .= $itoa64[($value >> 12) & 0x3f];
            if ($i++ >= 16) {
                break;
            }
            $output .= $itoa64[($value >> 18) & 0x3f];
        } while ($i < 16);

        return '$P$B'.$salt.$output;
    }

    public function test_wordpress_portable_password_can_sign_in_and_is_upgraded_to_bcrypt(): void
    {
        $user = User::factory()->create();
        $this->storePassword($user, $this->portableHash('Password1234'));

        $this->post('/connexion', [
            'email' => $user->email,
            'password' => 'Password1234',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $stored = DB::table('users')->where('id', $user->id)->value('password');
        $this->assertSame('bcrypt', password_get_info($stored)['algoName']);
        $this->assertTrue(Hash::check('Password1234', $stored));
    }

    public function test_wordpress_bcrypt_password_can_sign_in(): void
    {
        $user = User::factory()->create();
        $prehashed = base64_encode(hash_hmac('sha384', 'Password1234', 'wp-sha384', true));
        $this->storePassword($user, '$wp'.password_hash($prehashed, PASSWORD_BCRYPT));

        $this->post('/connexion', [
            'email' => $user->email,
            'password' => 'Password1234',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_argon_password_can_sign_in(): void
    {
        $user = User::factory()->create();
        $this->storePassword($user, password_hash('Password1234', PASSWORD_ARGON2ID));

        $this->post('/connexion', [
            'email' => $user->email,
            'password' => 'Password1234',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_legacy_password_shows_the_login_error_instead_of_a_server_error(): void
    {
        $user = User::factory()->create();
        $this->storePassword($user, $this->portableHash('Password1234'));

        $this->from('/connexion')->post('/connexion', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect('/connexion')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_unrecognized_stored_value_does_not_cause_a_server_error(): void
    {
        $user = User::factory()->create();
        $this->storePassword($user, '$unknown$format');

        $this->from('/connexion')->post('/connexion', [
            'email' => $user->email,
            'password' => 'Password1234',
        ])->assertRedirect('/connexion')->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
