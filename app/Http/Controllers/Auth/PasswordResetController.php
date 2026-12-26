<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetController
{
    public function requestForm(): View
    {
        return view('auth.forgot-password', ['title' => 'Mot de passe oublié']);
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
        ], [
            'email.required' => 'Saisissez votre adresse e-mail.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
        ]);

        $user = User::where('email', $data['email'])->first();
        if ($user?->isDisabled()) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Ce compte a été désactivé. Contactez le support.',
            ]);
        }

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', 'Si un compte correspond à cette adresse, un e-mail de réinitialisation a été envoyé.');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Veuillez patienter avant de demander un nouveau lien.',
            ]);
        }

        return back()->withInput($request->only('email'))->withErrors([
            'email' => 'Aucun compte n’est associé à cette adresse e-mail.',
        ]);
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'title' => 'Réinitialiser le mot de passe',
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'confirmed', PasswordRule::min(6)->letters()->numbers()],
        ], [
            'email.required' => 'Saisissez votre adresse e-mail.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'password.required' => 'Saisissez un nouveau mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins :min caractères.',
            'password.letters' => 'Le mot de passe doit contenir au moins une lettre.',
            'password.numbers' => 'Le mot de passe doit contenir au moins un chiffre.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);

        $status = Password::reset($data, function (User $user, string $password): void {
            if ($user->isDisabled()) {
                throw ValidationException::withMessages([
                    'email' => 'Ce compte a été désactivé. Contactez le support.',
                ]);
            }

            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            $message = match ($status) {
                Password::INVALID_TOKEN => 'Ce lien de réinitialisation est invalide ou a expiré.',
                Password::INVALID_USER => 'Aucun compte n’est associé à cette adresse e-mail.',
                Password::RESET_THROTTLED => 'Veuillez patienter avant de réessayer.',
                default => 'Impossible de réinitialiser le mot de passe.',
            };

            return back()->withInput($request->only('email'))->withErrors(['email' => $message]);
        }

        $user = User::where('email', $data['email'])->first();
        $destination = $user?->isAdmin() ? route('admin.login') : route('login');

        return redirect()->to($destination)->with('status', 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.');
    }
}
