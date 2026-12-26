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

        $sessionId = $request->session()->getId();
        $device = $this->security->deviceForSession($user, $sessionId);

        if ($device === null) {
            if (! $this->security->registerDevice($user, $request, $sessionId)) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = 'Ce compte est déjà utilisé sur '.SessionSecurity::MAX_DEVICES.' appareils autorisés. Déconnectez-vous sur un appareil existant pour vous connecter ici.';

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json(['message' => $message, 'code' => 'session_conflict'], 401);
                }

                return redirect()->route($request->routeIs('admin.*') ? 'admin.login' : 'login')
                    ->withErrors(['email' => $message]);
            }

            $device = $this->security->deviceForSession($user, $sessionId);
        }

        if ($device !== null) {
            $this->security->touchDevice($device, $request);
        }
        $this->security->touch($user);

        return $next($request);
    }
}
