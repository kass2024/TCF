<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attempt;
use App\Models\Enrollment;
use App\Models\Test;
use App\Models\User;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(): View
    {
        $stats = [
            'users' => User::count(),
            'active' => Enrollment::active()->count(),
            'pending' => Enrollment::where('status', Enrollment::STATUS_PENDING)->count(),
            'revenue' => (int) Enrollment::whereIn('status', [Enrollment::STATUS_ACTIVE, Enrollment::STATUS_EXPIRED])->sum('amount_cents'),
            'tests' => Test::published()->count(),
            'attempts' => Attempt::where('status', Attempt::STATUS_SUBMITTED)->count(),
        ];

        return view('admin.dashboard', [
            'title' => 'Administration',
            'stats' => $stats,
            'enrollments' => Enrollment::with(['user', 'plan'])->latest()->limit(8)->get(),
            'users' => User::latest()->limit(8)->get(),
        ]);
    }
}
