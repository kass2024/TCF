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
        $normalizeList = static function (string $key, array $allowed) use ($request): array {
            $values = array_map('strval', array_filter((array) $request->input($key, []), fn ($value) => $value !== null && $value !== ''));

            return array_values(array_unique(array_intersect($values, $allowed)));
        };
        $skillOptions = [
            'reading' => 'Compréhension écrite',
            'listening' => 'Compréhension orale',
            'grammar' => 'Structures de la langue',
        ];
        $stateOptions = ['published' => 'Publiée', 'draft' => 'Brouillon', 'incomplete' => 'Incomplète'];
        $accessOptions = ['all' => 'Tous les forfaits', 'selected' => 'Certains forfaits'];
        $sourceOptions = ['pcloud' => 'pCloud', 'local' => 'Créée ici'];

        $catalogSkills = $normalizeList('bank_skill', array_keys($skillOptions));
        $catalogStates = $normalizeList('bank_state', array_keys($stateOptions));
        $catalogAccess = $normalizeList('bank_access', array_keys($accessOptions));
        $catalogSources = $normalizeList('bank_source', array_keys($sourceOptions));
        $catalogView = $request->string('bank_view')->toString();
        if (! in_array($catalogView, ['incomplete', 'drafts', 'never'], true)) {
            $catalogView = 'all';
        }
        $catalogSort = $request->string('bank_sort')->toString();
        if (! in_array($catalogSort, ['recent', 'oldest', 'title'], true)) {
            $catalogSort = 'default';
        }

        $incompleteSql = '(select count(*) from questions as q_available where q_available.test_id = tests.id and q_available.available = 1) < '
            .'(select count(*) from questions as q_all where q_all.test_id = tests.id)';
        $allSeries = Test::withCount(['questions', 'bankQuestions', 'attempts'])->get();
        $hasIncompleteQuestions = fn (Test $test): bool => $test->questions_count < $test->bank_questions_count;
        $skillCounts = collect(array_keys($skillOptions))->mapWithKeys(fn (string $skill) => [
            $skill => $allSeries->where('skill', $skill)->count(),
        ])->all();
        $stateCounts = [
            'published' => $allSeries->where('published', true)->count(),
            'draft' => $allSeries->where('published', false)->count(),
            'incomplete' => $allSeries->filter($hasIncompleteQuestions)->count(),
        ];
        $accessCounts = [
            'all' => $allSeries->where('restricted_to_plans', false)->count(),
            'selected' => $allSeries->where('restricted_to_plans', true)->count(),
        ];
        $sourceCounts = [
            'pcloud' => $allSeries->filter(fn (Test $test) => $test->pcloud_quiz_id !== null)->count(),
            'local' => $allSeries->filter(fn (Test $test) => $test->pcloud_quiz_id === null)->count(),
        ];

        $catalogQuery = Test::with('plans')->withCount(['questions', 'bankQuestions', 'attempts'])
            ->when($catalogSearch !== '', fn ($query) => $query->where(fn ($test) => $test
                ->where('title', 'like', '%'.$catalogSearch.'%')
                ->when(ctype_digit($catalogSearch), fn ($matching) => $matching->orWhere('pcloud_quiz_id', (int) $catalogSearch))))
            ->when($catalogSkills !== [], fn ($query) => $query->whereIn('skill', $catalogSkills))
            ->when($catalogStates !== [], function ($query) use ($catalogStates, $incompleteSql): void {
                $query->where(function ($states) use ($catalogStates, $incompleteSql): void {
                    foreach ($catalogStates as $state) {
                        if ($state === 'published') {
                            $states->orWhere('published', true);
                        } elseif ($state === 'draft') {
                            $states->orWhere('published', false);
                        } elseif ($state === 'incomplete') {
                            $states->orWhereRaw($incompleteSql);
                        }
                    }
                });
            })
            ->when(count($catalogAccess) === 1, fn ($query) => $query->where('restricted_to_plans', $catalogAccess[0] === 'selected'))
            ->when(count($catalogSources) === 1, fn ($query) => $catalogSources[0] === 'pcloud'
                ? $query->whereNotNull('pcloud_quiz_id')
                : $query->whereNull('pcloud_quiz_id'));

        $filteredCatalog = clone $catalogQuery;
        $viewCounts = [
            'all' => (clone $filteredCatalog)->count(),
            'incomplete' => (clone $filteredCatalog)->whereRaw($incompleteSql)->count(),
            'drafts' => (clone $filteredCatalog)->where('published', false)->count(),
            'never' => (clone $filteredCatalog)->whereDoesntHave('attempts')->count(),
        ];

        $catalogQuery
            ->when($catalogView === 'incomplete', fn ($query) => $query->whereRaw($incompleteSql))
            ->when($catalogView === 'drafts', fn ($query) => $query->where('published', false))
            ->when($catalogView === 'never', fn ($query) => $query->whereDoesntHave('attempts'));
        match ($catalogSort) {
            'recent' => $catalogQuery->orderByDesc('created_at')->orderByDesc('id'),
            'oldest' => $catalogQuery->orderBy('created_at')->orderBy('id'),
            'title' => $catalogQuery->orderBy('title')->orderBy('id'),
            default => $catalogQuery->orderByRaw('CASE WHEN pcloud_quiz_id IS NULL THEN 1 ELSE 0 END')->orderBy('sort')->orderBy('id'),
        };
        $catalog = $catalogQuery->paginate(100, ['*'], 'catalog')->withQueryString()->fragment('catalogue');

        return view('admin.tests', [
            'title' => 'Suivi des tests',
            'attempts' => $attempts->paginate(25, ['*'], 'attempts')->withQueryString(),
            'catalog' => $catalog,
            'catalogSearch' => $catalogSearch,
            'catalogSkills' => $catalogSkills,
            'catalogStates' => $catalogStates,
            'catalogAccess' => $catalogAccess,
            'catalogSources' => $catalogSources,
            'catalogView' => $catalogView,
            'catalogSort' => $catalogSort,
            'skillOptions' => $skillOptions,
            'stateOptions' => $stateOptions,
            'accessOptions' => $accessOptions,
            'sourceOptions' => $sourceOptions,
            'skillCounts' => $skillCounts,
            'stateCounts' => $stateCounts,
            'accessCounts' => $accessCounts,
            'sourceCounts' => $sourceCounts,
            'viewCounts' => $viewCounts,
            'totalSeries' => $allSeries->count(),
            'totalQuestionCount' => $allSeries->sum('bank_questions_count'),
            'pcloudCount' => $sourceCounts['pcloud'],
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
