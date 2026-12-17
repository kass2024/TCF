<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveEnrollment
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $enrollment = $user?->practiceEnrollment();
        if ($user?->isAdmin() || $enrollment !== null) {
            $request->attributes->set('test_enrollment_id', $enrollment?->id);
            return $next($request);
        }

        $message = 'Un forfait actif est nécessaire pour accéder aux tests.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message, 'code' => 'enrollment_required'], 403);
        }

        return redirect()->route('dashboard')->withErrors(['access' => $message]);
    }
}
