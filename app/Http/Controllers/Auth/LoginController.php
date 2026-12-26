<?php

namespace App\Http\Controllers\Auth;

use App\Services\SessionSecurity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController
{
    public function create(): View
    {
        return view('auth.login', ['title' => 'Se connecter']);
    }

    public function createAdmin(Request $request): View|RedirectResponse
    {
        if ($request->user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login', ['title' => 'Connexion administrateur']);
    }

    public function store(Request $request, SessionSecurity $security): RedirectResponse
    {
        return $this->authenticate($request, $security);
    }

    public function storeAdmin(Request $request, SessionSecurity $security): RedirectResponse
    {
        return $this->authenticate($request, $security, adminOnly: true);
    }

    private function authenticate(Request $request, SessionSecurity $security, bool $adminOnly = false): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Trop de tentatives de connexion. Réessayez dans une minute.',
            ]);
        }

        if ($adminOnly) {
            $credentials['role'] = 'admin';
        }

        if (! Auth::attempt($credentials, false)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Ces identifiants ne correspondent à aucun compte.',
            ]);
        }

        if ($request->user()?->isDisabled()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Ce compte a été désactivé. Contactez le support.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();
        $user = $request->user();

        if (! $security->claim($user, $request)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Ce compte est déjà utilisé sur '.SessionSecurity::MAX_DEVICES.' appareils autorisés. Déconnectez-vous sur un appareil existant pour vous connecter ici.',
            ]);
        }

        if (\App\Support\FreeTrial::hasExpired($user)) {
            return redirect()->route('member.plans')->withErrors([
                'trial' => \App\Support\FreeTrial::EXPIRED_MESSAGE,
            ]);
        }

        $adminUrl = route('admin.dashboard');
        $intended = $request->session()->get('url.intended');
        if (is_string($intended)) {
            $intendedIsAdmin = $intended === $adminUrl || Str::startsWith($intended, [$adminUrl.'/', $adminUrl.'?']);
            if ($user->isAdmin() !== $intendedIsAdmin) {
                $request->session()->forget('url.intended');
            }
        }

        return redirect()->intended($user->isAdmin() ? $adminUrl : route('dashboard'));
    }

    public function destroy(Request $request, SessionSecurity $security): RedirectResponse
    {
        if ($request->user() !== null) {
            $security->release($request->user(), $request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $adminDestination = $request->routeIs('admin.logout') || $request->query('vers') === 'administration';

        return redirect()->route($adminDestination ? 'admin.login' : 'home');
    }
}
