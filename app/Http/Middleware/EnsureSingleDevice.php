<?php

namespace App\Http\Middleware;

use App\Services\SessionSecurity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleDevice
{
    public function __construct(private readonly SessionSecurity $security)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (! $this->security->isCurrentDevice($user, $request)) {
            // Accounts created outside the login form (seeded admin, tests) have
            // no bound session yet: adopt the first one. Any later login always
            // rewrites the id, so a second device is rejected.
            if ($user->active_session_id === null) {
                $this->security->claim($user, $request);
            } else {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = 'Ce compte est déjà utilisé sur un autre appareil. Une seule connexion est autorisée.';

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json(['message' => $message, 'code' => 'session_conflict'], 401);
                }

                return redirect()->route($request->routeIs('admin.*') ? 'admin.login' : 'login')
                    ->withErrors(['email' => $message]);
            }
        }

        $this->security->touch($user);

        return $next($request);
    }
}
