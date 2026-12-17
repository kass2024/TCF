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
    public function create(): View
    {
        return view('auth.register', ['title' => 'Créer un compte']);
    }

    public function store(Request $request, SessionSecurity $security): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:254', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'terms' => ['accepted'],
        ], [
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
