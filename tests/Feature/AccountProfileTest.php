<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountProfileTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/1WQAAAAASUVORK5CYII=';

    public function test_a_member_can_update_profile_and_upload_an_avatar(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['name' => 'Ancien Nom', 'email' => 'ancien@example.com']);
        $this->signIn($user);

        $this->get(route('member.account'))
            ->assertOk()
            ->assertSee('Mon compte')
            ->assertSee('Compte actif')
            ->assertSee('Changer le mot de passe');

        $this->post(route('member.account.profile'), [
            'name' => 'Nouveau Nom',
            'email' => 'nouveau@example.com',
            'phone' => '+250 788 000 111',
            'avatar' => UploadedFile::fake()->createWithContent('avatar.png', base64_decode(self::PNG)),
        ])->assertRedirect(route('member.account'));

        $user->refresh();
        $this->assertSame('Nouveau Nom', $user->name);
        $this->assertSame('nouveau@example.com', $user->email);
        $this->assertSame('+250 788 000 111', $user->phone);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('local')->assertExists($user->avatar_path);

        $this->get(route('avatars.show', $user))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->post(route('member.account.profile'), [
            'name' => 'Nouveau Nom',
            'email' => 'nouveau@example.com',
            'remove_avatar' => '1',
        ])->assertRedirect(route('member.account'));

        $this->assertNull($user->refresh()->avatar_path);
        $this->get(route('avatars.show', $user))->assertNotFound();
    }

    public function test_the_account_page_includes_the_photo_preview_controls(): void
    {
        $user = User::factory()->create(['name' => 'Marie Tremblay']);
        $this->signIn($user);

        $this->get(route('member.account'))
            ->assertOk()
            ->assertSee('Choisir une photo')
            ->assertSee('8 Mo maximum')
            ->assertSee('data-avatar-input', false)
            ->assertSee('data-avatar-preview', false)
            ->assertSee('Résumé du compte');
    }

    public function test_a_photo_larger_than_two_megabytes_is_accepted(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->signIn($user);

        $this->post(route('member.account.profile'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->createWithContent(
                'photo.png',
                base64_decode(self::PNG).str_repeat("\0", 3 * 1024 * 1024),
            ),
        ])->assertRedirect(route('member.account'))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        Storage::disk('local')->assertExists($user->avatar_path);
    }

    public function test_avatar_upload_rejects_invalid_files(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->signIn($user);

        $this->post(route('member.account.profile'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('avatar');

        $this->assertNull($user->refresh()->avatar_path);
    }

    public function test_a_member_can_change_password_with_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'Password1234']);
        $this->signIn($user);

        $this->post(route('member.account.password'), [
            'current_password' => 'WrongPassword1',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('Password1234', $user->refresh()->password));

        $this->post(route('member.account.password'), [
            'current_password' => 'Password1234',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('member.account'));
        $this->assertTrue(Hash::check('NewPassword123', $user->refresh()->password));
    }

    public function test_member_account_is_available_after_free_trial_expiry(): void
    {
        $user = User::factory()->create(['created_at' => now()->subHours(80)]);
        $this->signIn($user);

        $this->get(route('member.account'))->assertOk();
    }

    public function test_a_disabled_member_cannot_open_the_account_page(): void
    {
        $user = User::factory()->create();
        $this->signIn($user);
        $user->forceFill(['disabled_at' => now()])->save();

        $this->get(route('member.account'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_an_admin_can_update_profile_and_password(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'password' => 'Password1234',
        ]);
        $this->signIn($admin);

        $this->get(route('admin.account'))
            ->assertOk()
            ->assertSee('Mon profil')
            ->assertSee('Compte actif');

        $this->post(route('admin.account.profile'), [
            'name' => 'Admin Modifié',
            'email' => 'admin-new@example.com',
            'phone' => '+1 514 555 0100',
            'avatar' => UploadedFile::fake()->createWithContent('avatar.png', base64_decode(self::PNG)),
        ])->assertRedirect(route('admin.account'));

        $admin->refresh();
        $this->assertSame('Admin Modifié', $admin->name);
        $this->assertSame('admin-new@example.com', $admin->email);
        $this->assertNotNull($admin->avatar_path);
        Storage::disk('local')->assertExists($admin->avatar_path);

        $this->get(route('admin.settings'))
            ->assertOk()
            ->assertSee(route('admin.account'), false);

        $this->post(route('admin.account.password'), [
            'current_password' => 'Password1234',
            'password' => 'NewAdminPass123',
            'password_confirmation' => 'NewAdminPass123',
        ])->assertRedirect(route('admin.account'));
        $this->assertTrue(Hash::check('NewAdminPass123', $admin->refresh()->password));
    }

    public function test_both_login_pages_link_to_password_reset(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'), false);
        $this->get(route('admin.login'))->assertOk()->assertSee(route('password.request'), false);
        $this->get(route('password.request'))->assertOk()->assertSee('Mot de passe oublié');
    }

    public function test_an_active_member_can_request_a_password_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_a_member_can_reset_password_with_a_valid_token(): void
    {
        $user = User::factory()->create(['password' => 'Password1234']);
        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Réinitialiser le mot de passe');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPassword123', $user->refresh()->password));
    }

    public function test_an_admin_password_reset_redirects_to_admin_login(): void
    {
        $admin = User::factory()->admin()->create();
        $token = Password::broker()->createToken($admin);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'NewAdminPass123',
            'password_confirmation' => 'NewAdminPass123',
        ])->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('NewAdminPass123', $admin->refresh()->password));
    }

    public function test_an_invalid_reset_token_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'Password1234']);

        $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Password1234', $user->refresh()->password));
    }

    public function test_a_disabled_account_cannot_request_or_complete_a_password_reset(): void
    {
        Notification::fake();
        $user = User::factory()->create(['password' => 'Password1234']);
        $user->forceFill(['disabled_at' => now()])->save();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasErrors('email');
        Notification::assertNotSentTo($user, ResetPasswordNotification::class);

        $token = Password::broker()->createToken($user);
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Password1234', $user->refresh()->password));
    }
}
