<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attempt;
use App\Models\Plan;
use App\Models\Test;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TestActivityController
{
    public function updatePlans(Request $request, Test $test): RedirectResponse
    {
        $data = $request->validate([
            'plan_access' => ['required', 'string', Rule::in(['all', 'selected'])],
            'plan_ids' => ['sometimes', 'array'],
            'plan_ids.*' => ['integer', 'distinct', Rule::exists('plans', 'id')],
        ]);

        $restricted = $data['plan_access'] === 'selected';

        DB::transaction(function () use ($test, $restricted, $data): void {
            $lockedTest = Test::lockForUpdate()->findOrFail($test->id);
            $lockedTest->update(['restricted_to_plans' => $restricted]);
            $lockedTest->plans()->sync($restricted ? ($data['plan_ids'] ?? []) : []);
        });

        return back()->with('status', 'Les forfaits de ce test ont été enregistrés.');
    }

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

        $catalogSearch = $request->string('bank_q')->trim()->limit(100, '')->toString();
        $catalogSkill = $request->string('bank_skill')->toString();
        $catalogSource = $request->string('bank_source')->toString();
        $catalog = Test::with('plans')->withCount(['questions', 'bankQuestions', 'attempts'])
            ->when($catalogSearch !== '', fn ($query) => $query->where(fn ($test) => $test
                ->where('title', 'like', '%'.$catalogSearch.'%')
                ->when(ctype_digit($catalogSearch), fn ($matching) => $matching->orWhere('pcloud_quiz_id', (int) $catalogSearch))))
            ->when(in_array($catalogSkill, ['reading', 'listening'], true), fn ($query) => $query->where('skill', $catalogSkill))
            ->when($catalogSource === 'pcloud', fn ($query) => $query->whereNotNull('pcloud_quiz_id'))
            ->when($catalogSource === 'local', fn ($query) => $query->whereNull('pcloud_quiz_id'))
            ->orderByRaw('CASE WHEN pcloud_quiz_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sort')->orderBy('id');

        return view('admin.tests', [
            'title' => 'Suivi des tests',
            'attempts' => $attempts->paginate(25, ['*'], 'attempts')->withQueryString(),
            'catalog' => $catalog->paginate(100, ['*'], 'catalog')->withQueryString()->fragment('catalogue'),
            'catalogSource' => $catalogSource,
            'pcloudCount' => Test::whereNotNull('pcloud_quiz_id')->count(),
            'catalogSearch' => $catalogSearch,
            'catalogSkill' => $catalogSkill,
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
