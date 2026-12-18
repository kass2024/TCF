<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\Payments\PaymentReconciler;
use App\Models\Test;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request, PaymentReconciler $payments): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $enrollment = $user->activeEnrollment();
        if ($enrollment === null) {
            $pending = $user->enrollments()->awaitingPayment()->latest()->first();
            if ($pending !== null && ($pending->stripe_checkout_session_id || $pending->provider_reference)
                && Cache::add('member-payment-refresh:'.$pending->id, true, now()->addSeconds(30))) {
                $payments->refresh($pending);
                $enrollment = $user->activeEnrollment();
            }
        }
        $testAccess = $enrollment !== null;
        $enrollments = $user->enrollments()->with('plan')->latest()->limit(10)->get();
        $tests = Test::published()->when($testAccess, fn ($query) => $query->availableTo($user))
            ->withCount('questions')->orderBy('sort')->get();
        $attempts = $user->attempts()->with('test')->latest()->limit(10)->get();

        $submitted = $user->attempts()->where('status', 'submitted')->get();

        $stats = [
            'attempts' => $submitted->count(),
            'average' => $submitted->isEmpty() ? null : (int) round($submitted->avg(fn ($attempt) => $attempt->scorePercent() ?? 0)),
            'best' => $submitted->isEmpty() ? null : $submitted->max(fn ($attempt) => $attempt->scorePercent() ?? 0),
        ];

        $plans = $testAccess ? collect() : Plan::active()->orderBy('sort')->get()->groupBy('group_key');

        return view('dashboard', [
            'title' => 'Mon espace',
            'user' => $user,
            'enrollment' => $enrollment,
            'testAccess' => $testAccess,
            'enrollments' => $enrollments,
            'tests' => $tests,
            'attempts' => $attempts,
            'stats' => $stats,
            'plans' => $plans,
        ]);
    }
}
