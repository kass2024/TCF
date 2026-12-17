<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\SessionSecurity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController
{
    private const PASSWORD_MIN_LENGTH = 6;

    public function create(): View
    {
        return view('auth.register', [
            'title' => 'Créer un compte',
            'passwordMinimum' => self::PASSWORD_MIN_LENGTH,
        ]);
    }

    public function store(Request $request, SessionSecurity $security): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:254', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(self::PASSWORD_MIN_LENGTH)->letters()->numbers()],
            'terms' => ['accepted'],
        ], [
            'password.required' => 'Saisissez un mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins :min caractères.',
            'password.letters' => 'Le mot de passe doit contenir au moins une lettre.',
            'password.numbers' => 'Le mot de passe doit contenir au moins un chiffre.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'terms.accepted' => 'Vous devez accepter les conditions générales pour créer un compte.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => 'student',
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $security->claim($user, $request);

        return redirect()->route('dashboard')->with('status', 'Votre compte est créé. Choisissez un forfait pour débloquer les tests.');
    }
}
