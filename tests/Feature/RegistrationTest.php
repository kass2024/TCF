<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_can_create_an_account_and_is_signed_in(): void
    {
        $response = $this->post('/inscription', [
            'name' => 'Amina Diallo',
            'email' => 'amina@example.com',
            'phone' => '+221 77 000 00 00',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'amina@example.com')->firstOrFail();
        $this->assertSame('student', $user->role);
        $this->assertNotNull($user->active_session_id);
    }

    public function test_a_six_character_password_can_be_used(): void
    {
        $this->post('/inscription', [
            'name' => 'Amina Diallo',
            'email' => 'amina@example.com',
            'password' => 'Ab1234',
            'password_confirmation' => 'Ab1234',
            'terms' => '1',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_a_password_shorter_than_six_characters_is_rejected(): void
    {
        $this->post('/inscription', [
            'name' => 'Amina Diallo',
            'email' => 'amina@example.com',
            'password' => 'Ab123',
            'password_confirmation' => 'Ab123',
            'terms' => '1',
        ])->assertSessionHasErrors(['password' => 'Le mot de passe doit contenir au moins 6 caractères.']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'amina@example.com']);
    }

    public function test_password_composition_errors_are_in_french(): void
    {
        $this->post('/inscription', [
            'name' => 'Amina Diallo',
            'email' => 'amina@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
            'terms' => '1',
        ])->assertSessionHasErrors(['password' => 'Le mot de passe doit contenir au moins une lettre.']);
    }

    public function test_terms_must_be_accepted(): void
    {
        $this->post('/inscription', [
            'name' => 'Amina Diallo',
            'email' => 'amina@example.com',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
        ])->assertSessionHasErrors('terms');

        $this->assertGuest();
    }

    public function test_an_email_can_only_be_used_once(): void
    {
        User::factory()->create(['email' => 'amina@example.com']);

        $this->post('/inscription', [
            'name' => 'Amina Diallo',
            'email' => 'amina@example.com',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
            'terms' => '1',
        ])->assertSessionHasErrors('email');
    }
}
