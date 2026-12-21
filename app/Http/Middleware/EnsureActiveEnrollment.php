<?php

namespace App\Http\Middleware;

use App\Models\Attempt;
use App\Models\Test;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveEnrollment
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $enrollment = $user?->activePaidEnrollment();
        $isAdmin = $user?->isAdmin() ?? false;

        if (! $isAdmin && $enrollment === null) {
            return $this->deny($request, 'Un forfait actif est nécessaire pour accéder aux tests.', 'enrollment_required');
        }

        $attempt = $request->route('attempt');
        if ($attempt instanceof Attempt) {
            abort_unless($attempt->user_id === $user->id, 403);
        }

        $test = $request->route('test') ?? $attempt?->test;
        if ($test instanceof Test && $test->restricted_to_plans) {
            $enrollment = $user->activePaidEnrollment($test);
            if (! $isAdmin && $enrollment === null) {
                return $this->deny($request, 'Ce test n’est pas inclus dans vos forfaits actifs.', 'test_not_in_plan');
            }
        }

        $request->attributes->set('test_enrollment_id', $enrollment?->id);

        return $next($request);
    }

    private function deny(Request $request, string $message, string $code): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message, 'code' => $code], 403);
        }

        return redirect()->route('dashboard')->withErrors(['access' => $message]);
    }
}
