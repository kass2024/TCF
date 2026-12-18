<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\Test;
use App\Models\User;
use App\Services\Payments\PaymentReconciler;
use App\Support\TestPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request, PaymentReconciler $payments): View
    {
        $user = $request->user();
        $pending = $user->enrollments()->openPayment()->latest('id')->first();
        if ($pending && ($pending->stripe_checkout_session_id || $pending->provider_reference)
            && Cache::add('member-payment-refresh:'.$pending->id, true, now()->addSeconds(30))) {
            $pending = $payments->refresh($pending);
        }

        $enrollment = $user->activeEnrollment()?->load('plan');
        $catalog = $this->catalog($user, $enrollment);
        $recent = $user->attempts()->with('test')->latest('started_at')->latest('id')->limit(5)->get();
        $submitted = $user->attempts()->where('status', Attempt::STATUS_SUBMITTED)->get(['score', 'total']);

        return view('dashboard', [
            'title' => 'Vue d’ensemble',
            'user' => $user,
            'enrollment' => $enrollment,
            'pending' => $pending?->payment_status === 'pending' ? $pending->load('plan') : null,
            'recent' => $recent,
            'tests' => (clone $catalog)->withCount('questions')->limit(4)->get(),
            'testCount' => (clone $catalog)->reorder()->count(),
            'stats' => [
                'attempts' => $submitted->count(),
                'average' => $submitted->isEmpty() ? null : (int) round($submitted->avg(fn (Attempt $attempt) => $attempt->scorePercent() ?? 0)),
                'best' => $submitted->max(fn (Attempt $attempt) => $attempt->scorePercent()),
            ],
        ]);
    }

    public function tests(Request $request): View
    {
        $user = $request->user();
        $enrollment = $user->activeEnrollment()?->load('plan');
        $search = $request->string('q')->trim()->limit(100, '')->toString();
        $skill = $request->string('skill')->toString();
        $tests = $this->catalog($user, $enrollment)
            ->when($search !== '', fn (Builder $query) => $query->where('title', 'like', '%'.$search.'%'))
            ->when(isset(Test::SKILL_LABELS[$skill]), fn (Builder $query) => $query->where('skill', $skill))
            ->withCount('questions')->get();

        return view('member.tests', [
            'title' => 'Banque de tests',
            'enrollment' => $enrollment,
            'testGroups' => $tests->groupBy('skill'),
            'testCount' => $tests->count(),
            'questionCount' => $tests->sum('questions_count'),
            'skillLabels' => Test::SKILL_LABELS,
            'search' => $search,
            'skill' => $skill,
        ]);
    }

    public function results(Request $request): View
    {
        $user = $request->user();

        return view('member.results', [
            'title' => 'Résultats',
            'enrollment' => $user->activeEnrollment()?->load('plan'),
            'attempts' => $user->attempts()->with('test')->latest('started_at')->latest('id')->paginate(15),
        ]);
    }

    public function result(Request $request, Attempt $attempt): View
    {
        abort_unless($attempt->user_id === $request->user()->id && $attempt->isSubmitted(), 404);

        return view('member.result', [
            'title' => 'Correction',
            'enrollment' => $request->user()->activeEnrollment()?->load('plan'),
            'result' => TestPresenter::attempt($attempt),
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

    public function billing(Request $request): View
    {
        $user = $request->user();

        return view('member.billing', [
            'title' => 'Facturation et paiements',
            'enrollment' => $user->activeEnrollment()?->load('plan'),
            'payments' => $user->enrollments()->whereNotNull('payment_provider')->with(['plan', 'previousEnrollment.plan'])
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

    private function catalog(User $user, ?Enrollment $current): Builder
    {
        return Test::published()->when($current !== null, fn (Builder $query) => $query->availableTo($user))
            ->orderBy('sort')->orderBy('id');
    }
}
