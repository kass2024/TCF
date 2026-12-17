<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Test;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $enrollment = $user->activeEnrollment();
        $enrollments = $user->enrollments()->with('plan')->latest()->limit(10)->get();
        $tests = Test::published()->withCount('questions')->orderBy('sort')->get();
        $attempts = $user->attempts()->with('test')->latest()->limit(10)->get();

        $submitted = $user->attempts()->where('status', 'submitted')->get();

        $stats = [
            'attempts' => $submitted->count(),
            'average' => $submitted->isEmpty() ? null : (int) round($submitted->avg(fn ($attempt) => $attempt->scorePercent() ?? 0)),
            'best' => $submitted->isEmpty() ? null : $submitted->max(fn ($attempt) => $attempt->scorePercent() ?? 0),
        ];

        $plans = Plan::active()->orderBy('sort')->get()->groupBy('group_key');

        return view('dashboard', [
            'title' => 'Mon espace',
            'user' => $user,
            'enrollment' => $enrollment,
            'testAccess' => $user->isAdmin() || $user->practiceEnrollment() !== null,
            'enrollments' => $enrollments,
            'tests' => $tests,
            'attempts' => $attempts,
            'stats' => $stats,
            'plans' => $plans,
        ]);
    }
}
