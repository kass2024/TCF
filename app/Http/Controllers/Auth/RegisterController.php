<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\Referrals\ReferralService;
use App\Services\SessionSecurity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController
{
    private const PASSWORD_MIN_LENGTH = 6;

    public function create(Request $request, ReferralService $referrals): View
    {
        return view('auth.register', [
            'title' => 'Créer un compte',
            'passwordMinimum' => self::PASSWORD_MIN_LENGTH,
            'referralCode' => old('referral_code', $this->pendingReferralCode($request, $referrals)),
        ]);
    }

    public function store(Request $request, SessionSecurity $security, ReferralService $referrals): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:254', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'referral_code' => ['nullable', 'string', 'max:20'],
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

        $code = trim((string) ($data['referral_code'] ?? ''));
        if ($code === '') {
            $code = (string) $this->pendingReferralCode($request, $referrals);
        }
        $referrals->claim($user, $code, (string) $request->cookie('visitor_uid'));

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('referral_code');
        $security->claim($user, $request);

        return redirect()->route('dashboard')->with('status', 'Votre compte est créé. Choisissez un forfait pour débloquer les tests.');
    }

    private function pendingReferralCode(Request $request, ReferralService $referrals): ?string
    {
        foreach ([$request->query('ref'), $request->session()->get('referral_code'), $request->cookie('referral_code')] as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            $referrer = $referrals->findReferrer($candidate);
            if ($referrer !== null) {
                return $referrer->referral_code;
            }
        }

        return null;
    }
}
