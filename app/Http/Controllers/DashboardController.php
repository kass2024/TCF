<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\Test;
use App\Models\User;
use App\Services\FormationLessonService;
use App\Services\Payments\PaymentReconciler;
use App\Services\TcfProfileService;
use App\Services\TcfResultService;
use App\Support\TestPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request, PaymentReconciler $payments, FormationLessonService $formationLessons, TcfProfileService $profiles): View
    {
        $user = $request->user();
        $pending = $user->enrollments()->openPayment()->latest('id')->first();
        if ($pending && ($pending->stripe_checkout_session_id || $pending->dodo_checkout_session_id || $pending->provider_reference)
            && Cache::add('member-payment-refresh:'.$pending->id, true, now()->addSeconds(30))) {
            $pending = $payments->refresh($pending);
        }

        $enrollment = $user->activePaidEnrollment()?->load('plan');
        $catalog = $this->catalog($user);
        $recent = $user->attempts()->with('test')->latest('started_at')->latest('id')->limit(5)->get();
        $inProgress = $user->attempts()->with('test')
            ->where('status', Attempt::STATUS_IN_PROGRESS)
            ->latest('started_at')->latest('id')->first();
        $submitted = $user->attempts()->where('status', Attempt::STATUS_SUBMITTED)->get(['score', 'total']);
        $recentSubmitted = $user->attempts()->with('test')
            ->where('status', Attempt::STATUS_SUBMITTED)
            ->whereNotNull('score')
            ->latest('completed_at')->latest('submitted_at')->latest('id')->limit(5)->get();
        $formationEnrollment = $user->enrollments()
            ->whereHas('plan', fn (Builder $plan) => $plan->where('group_key', 'formations'))
            ->whereIn('payment_status', ['paid', 'partially_refunded'])
            ->with(['plan', 'lessonSessions.teacher'])->latest('id')->first();
        $profile = $profiles->profile($user);
        $dashboardTests = (clone $catalog)->withCount('questions')->limit(4)->get();
        $nextLesson = $formationEnrollment?->lessonSessions
            ->filter(fn ($lesson) => in_array($lesson->status, ['scheduled', 'rescheduled'], true)
                && $lesson->scheduled_at !== null && $lesson->scheduled_at->isFuture())
            ->sortBy('scheduled_at')->first();
        $resumeQuestions = $inProgress?->test?->questions()->count() ?? 0;
        $resumeAnswered = $inProgress?->answers()->count() ?? 0;
        $resumeRemaining = $inProgress?->started_at
            ? max(0, (int) ceil(now()->diffInSeconds($inProgress->started_at->copy()->addMinutes($inProgress->test?->duration_minutes ?? 0), false) / 60))
            : 0;

        return view('dashboard', [
            'title' => 'Vue d’ensemble',
            'user' => $user,
            'enrollment' => $enrollment,
            'pending' => $pending?->payment_status === 'pending' ? $pending->load('plan') : null,
            'recent' => $recent,
            'inProgress' => $inProgress,
            'resumeQuestions' => $resumeQuestions,
            'resumeAnswered' => $resumeAnswered,
            'resumeRemaining' => $resumeRemaining,
            'recentSubmitted' => $recentSubmitted,
            'profile' => $profile,
            'focusItems' => $this->focusItems($profile, $dashboardTests),
            'formationEnrollment' => $formationEnrollment,
            'formationLessons' => $formationLessons,
            'nextLesson' => $nextLesson,
            'tests' => $dashboardTests,
            'testCount' => (clone $catalog)->reorder()->count(),
            'stats' => [
                'attempts' => $submitted->count(),
                'average' => $submitted->isEmpty() ? null : (int) round($submitted->avg(fn (Attempt $attempt) => $attempt->scorePercent() ?? 0)),
                'best' => $submitted->max(fn (Attempt $attempt) => $attempt->scorePercent()),
            ],
        ]);
    }

    private function focusItems(array $profile, $tests): array
    {
        $target = (int) ($profile['target_nclc'] ?? config('tcf_results.target_nclc', 7));
        $items = [];

        if ($tests->isNotEmpty()) {
            $firstTest = $tests->first();
            $questionCount = (int) ($firstTest->questions_count ?? $firstTest->questions()->count());
            $additionalTitles = $tests->slice(1)->pluck('title')->implode(' · ');
            $testDetail = $questionCount > 0
                ? $firstTest->title.' · '.$questionCount.' questions · '.$firstTest->duration_minutes.' min'
                : $tests->pluck('title')->implode(' · ');
            if ($additionalTitles !== '') {
                $testDetail .= ' · '.$additionalTitles;
            }

            $items[] = [
                'title' => $profile['rows'] === [] ? 'Passer un test de '.mb_strtolower($firstTest->skillLabel()) : 'Continuer avec une série',
                'detail' => $testDetail,
                'meta' => $tests->count().' '.(count($tests) === 1 ? 'série disponible' : 'séries disponibles'),
                'action' => $profile['rows'] === [] ? 'Commencer' : 'S’entraîner',
                'url' => route('member.tests'),
                'icon' => 'clipboard-list',
                'tone' => 'info',
            ];
        }

        foreach (['CO', 'CE', 'EE', 'EO'] as $section) {
            $row = $profile['rows'][$section] ?? null;
            $meta = config('tcf_results.sections.'.$section, []);
            $label = (string) ($meta['label'] ?? $section);
            $skill = (string) ($meta['skill'] ?? '');

            if ($row === null) {
                $items[] = [
                    'title' => 'Commencer en '.$label,
                    'detail' => 'Aucun résultat enregistré pour cette épreuve.',
                    'meta' => 'Objectif NCLC '.$target,
                    'action' => 'Commencer',
                    'url' => route('member.tests', ['skill' => $skill]),
                    'icon' => $skill === 'listening' ? 'headphones' : ($skill === 'reading' ? 'book-open' : 'pen-line'),
                    'tone' => 'warning',
                ];
                continue;
            }

            if (! $row['target_nclc_met']) {
                $items[] = [
                    'title' => 'Renforcer '.$label,
                    'detail' => ($row['test_title'] ?? 'Dernier test').' · '.$row['date'],
                    'meta' => 'NCLC '.$row['nclc'].' · objectif NCLC '.$target,
                    'action' => 'S’entraîner',
                    'url' => route('member.result', $row['attempt_id'] ?? 0) ?: route('member.tests', ['skill' => $skill]),
                    'icon' => $skill === 'listening' ? 'headphones' : ($skill === 'reading' ? 'book-open' : 'pen-line'),
                    'tone' => 'warning',
                ];
            }
        }

        if (count($items) < 3) {
            $items[] = [
                'title' => 'Passer un test blanc',
                'detail' => 'Entraînez-vous dans les conditions de l’examen.',
                'meta' => 'Compréhension orale ou écrite',
                'action' => 'Commencer',
                'url' => route('member.tests'),
                'icon' => 'clipboard-list',
                'tone' => 'info',
            ];
            $items[] = [
                'title' => 'Mettre à jour mon profil TCF',
                'detail' => 'Comparez vos niveaux et fixez votre objectif NCLC.',
                'meta' => 'Objectif NCLC '.$target,
                'action' => 'Modifier',
                'url' => route('member.profile'),
                'icon' => 'target',
                'tone' => 'info',
            ];
        }

        return array_slice($items, 0, 3);
    }

    public function tests(Request $request): View
    {
        $user = $request->user();
        $enrollment = $user->activePaidEnrollment()?->load('plan');
        $search = $request->string('q')->trim()->limit(100, '')->toString();
        $skill = $request->string('skill')->toString();
        $tests = $this->catalog($user)
            ->when($search !== '', fn (Builder $query) => $query->where('title', 'like', '%'.$search.'%'))
            ->when(isset(Test::SKILL_LABELS[$skill]), fn (Builder $query) => $query->where('skill', $skill))
            ->withCount('questions')->get();
        $attempts = $user->attempts()
            ->whereIn('status', [Attempt::STATUS_IN_PROGRESS, Attempt::STATUS_SUBMITTED])
            ->orderByDesc('started_at')->orderByDesc('id')->get()->groupBy('test_id');
        $testStatuses = [];
        $attemptIds = [];
        foreach ($tests as $test) {
            $testAttempt = $attempts->get($test->id)?->first();
            $testStatuses[$test->id] = $testAttempt === null
                ? 'todo'
                : ($testAttempt->status === Attempt::STATUS_IN_PROGRESS ? 'in_progress' : 'done');
            if ($testAttempt !== null) {
                $attemptIds[$test->id] = $testAttempt->id;
            }
        }
        $statusCounts = [
            'all' => $tests->count(),
            'todo' => count(array_filter($testStatuses, fn ($status) => $status === 'todo')),
            'in_progress' => count(array_filter($testStatuses, fn ($status) => $status === 'in_progress')),
            'done' => count(array_filter($testStatuses, fn ($status) => $status === 'done')),
        ];

        return view('member.tests', [
            'title' => 'Banque de tests',
            'enrollment' => $enrollment,
            'testGroups' => $tests->groupBy('skill'),
            'testCount' => $tests->count(),
            'questionCount' => $tests->sum('questions_count'),
            'skillLabels' => Test::SKILL_LABELS,
            'search' => $search,
            'skill' => $skill,
            'testStatuses' => $testStatuses,
            'attemptIds' => $attemptIds,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function results(Request $request, TcfProfileService $profiles): View
    {
        $user = $request->user();
        $mode = $request->query('mode') === 'best' ? 'best' : 'latest';

        return view('member.results', [
            'title' => 'Résultats',
            'enrollment' => $user->activeEnrollment()?->load('plan'),
            'attempts' => $user->attempts()->with('test')->latest('started_at')->latest('id')->paginate(15),
            'history' => $profiles->history($user),
            'profile' => $profiles->profile($user, $mode === 'best'),
            'mode' => $mode,
        ]);
    }

    public function result(Request $request, Attempt $attempt, TcfResultService $results): View
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);
        $attempt = $results->autoSubmitIfExpired($attempt);
        abort_unless($attempt->isSubmitted(), 404);

        return view('member.result', [
            'title' => 'Résultats',
            'enrollment' => $request->user()->activeEnrollment()?->load('plan'),
            'attempt' => $attempt,
            'result' => TestPresenter::attempt($attempt->refresh()),
        ]);
    }

    public function certificate(Request $request, Attempt $attempt, TcfResultService $results): View
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);
        $attempt = $results->autoSubmitIfExpired($attempt);
        abort_unless($attempt->isSubmitted() && ! $attempt->isPendingGrading(), 404);

        $result = TestPresenter::attempt($attempt->refresh());

        return view('member.certificate', [
            'title' => 'Attestation de test — '.$result['test']['title'],
            'result' => $result,
            'user' => $request->user(),
            'attempt' => $attempt,
            'reference' => strtoupper($result['section']).'-TEST-'.str_pad((string) $attempt->id, 6, '0', STR_PAD_LEFT),
        ]);
    }

    public function profile(Request $request, TcfProfileService $profiles): View
    {
        $mode = $request->query('mode') === 'best' ? 'best' : 'latest';

        return view('member.profile', [
            'title' => 'Profil TCF',
            'enrollment' => $request->user()->activeEnrollment()?->load('plan'),
            'profile' => $profiles->profile($request->user(), $mode === 'best'),
            'mode' => $mode,
        ]);
    }

    public function plans(Request $request): View
    {
        $user = $request->user();
        $enrollment = $user->activeEnrollment()?->load('plan');
        $plans = Plan::active()->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (Plan $plan) => $plan->canBePurchased($enrollment))->groupBy('group_key');
        $pending = $user->enrollments()->openPayment()->latest('id')->first();

        return view('member.plans', [
            'title' => 'Mon forfait',
            'enrollment' => $enrollment,
            'plans' => $plans,
            'pending' => $pending?->payment_status === 'pending' ? $pending->load('plan') : null,
        ]);
    }

    public function lessons(Request $request, FormationLessonService $lessons): View
    {
        $user = $request->user();
        $enrollments = $user->enrollments()
            ->whereHas('plan', fn (Builder $query) => $query->where('group_key', 'formations'))
            ->whereIn('payment_status', ['paid', 'partially_refunded', 'refunded'])
            ->with(['plan', 'lessonSessions.teacher'])
            ->latest('id')->get();

        return view('member.lessons', [
            'title' => 'Mes cours de formation',
            'enrollment' => $user->activeEnrollment()?->load('plan'),
            'formationEnrollments' => $enrollments,
            'lessons' => $lessons,
        ]);
    }

    public function billing(Request $request): View
    {
        $user = $request->user();

        return view('member.billing', [
            'title' => 'Facturation et paiements',
            'enrollment' => $user->activeEnrollment()?->load('plan'),
            'payments' => $user->enrollments()->whereNotNull('payment_provider')
                ->whereIn('payment_status', ['paid', 'partially_refunded', 'refunded'])
                ->with(['plan', 'previousEnrollment.plan'])
                ->latest('id')->paginate(15),
        ]);
    }

    public function refreshPayment(Request $request, Enrollment $enrollment, PaymentReconciler $payments): RedirectResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->payment_provider !== null, 404);
        $payment = $payments->refresh($enrollment);
        $status = Enrollment::PAYMENT_STATUSES[$payment->payment_status] ?? 'À vérifier';

        return redirect()->route('member.billing')->with('status', 'Statut du paiement · '.$status);
    }

    private function catalog(User $user): Builder
    {
        return Test::published()->availableTo($user)
            ->orderBy('sort')->orderBy('id');
    }
}
