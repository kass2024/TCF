<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attempt;
use App\Models\Plan;
use App\Models\Test;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestActivityController
{
    public function __invoke(Request $request): View
    {
        $status = $request->string('status')->toString();
        $testId = $request->integer('test');
        $planId = $request->integer('plan');
        $paymentId = $request->integer('payment');
        $search = $request->string('q')->trim()->limit(100, '')->toString();

        $attempts = Attempt::with(['test', 'user', 'enrollment.plan'])
            ->latest('started_at')->latest('id')
            ->when($testId > 0, fn ($query) => $query->where('test_id', $testId))
            ->when($paymentId > 0, fn ($query) => $query->where('enrollment_id', $paymentId))
            ->when($planId > 0, fn ($query) => $query->whereHas('enrollment', fn ($payment) => $payment->where('plan_id', $planId)))
            ->when(in_array($status, [Attempt::STATUS_IN_PROGRESS, Attempt::STATUS_SUBMITTED], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->whereHas('user', fn ($user) => $user
                ->where('email', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%')));

        return view('admin.tests', [
            'title' => 'Suivi des tests',
            'attempts' => $attempts->paginate(25, ['*'], 'attempts')->withQueryString(),
            'catalog' => Test::withCount(['questions', 'attempts'])->orderBy('sort')->paginate(15, ['*'], 'catalog')->withQueryString(),
            'tests' => Test::orderBy('sort')->get(['id', 'title']),
            'plans' => Plan::orderBy('sort')->get(['id', 'name']),
            'search' => $search,
            'status' => $status,
            'testId' => $testId,
            'planId' => $planId,
            'paymentId' => $paymentId,
        ]);
    }
}
