<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attempt;
use App\Models\Enrollment;
use App\Models\PaymentSetting;
use App\Models\Test;
use App\Models\User;
use App\Services\Analytics\VisitorAnalyticsService;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(VisitorAnalyticsService $analytics): View
    {
        $confirmedStatuses = ['paid', 'partially_refunded'];
        $recordedPayments = Enrollment::whereNotNull('payment_provider');
        $stats = [
            'customers' => User::where('role', 'student')->count(),
            'active' => User::where('role', 'student')
                ->whereHas('enrollments', fn ($enrollments) => $enrollments->active())->count(),
            'pending' => (clone $recordedPayments)->where('payment_status', 'pending')->count(),
            'paid' => (clone $recordedPayments)->whereIn('payment_status', $confirmedStatuses)->count(),
            'tests' => Test::published()->count(),
            'attempts' => Attempt::where('status', Attempt::STATUS_SUBMITTED)->count(),
            'in_progress' => Attempt::where('status', Attempt::STATUS_IN_PROGRESS)->count(),
            'drafts' => Test::where('published', false)->count(),
            'new_customers' => User::where('role', 'student')->where('created_at', '>=', now()->subDays(7))->count(),
        ];

        $confirmed = (clone $recordedPayments)->whereNotNull('paid_at')
            ->whereIn('payment_status', [...$confirmedStatuses, 'refunded']);

        $totals = (clone $confirmed)->whereNotNull('payment_currency')
            ->select('payment_currency', 'payment_mode')
            ->selectRaw('SUM(payment_amount_minor) AS collected, SUM(refunded_amount_minor) AS refunded')
            ->groupBy('payment_currency', 'payment_mode')->orderBy('payment_currency')->get();

        $today = today()->toImmutable();
        $firstDay = $today->subDays(6);
        $confirmedByDay = (clone $confirmed)
            ->where('paid_at', '>=', $firstDay)->where('paid_at', '<', $today->addDay())
            ->selectRaw('DATE(paid_at) AS payment_day, COUNT(*) AS payment_count')
            ->groupByRaw('DATE(paid_at)')
            ->pluck('payment_count', 'payment_day');

        $activity = collect(range(0, 6))->map(function (int $offset) use ($firstDay, $confirmedByDay): array {
            $day = $firstDay->addDays($offset);

            return ['label' => $day->format('d/m'), 'count' => (int) $confirmedByDay->get($day->toDateString(), 0)];
        });

        return view('admin.dashboard', [
            'title' => 'Tableau de bord',
            'stats' => $stats,
            'totals' => $totals,
            'activity' => $activity,
            'chartMax' => max(1, $activity->max('count')),
            'pendingLatest' => (clone $recordedPayments)->where('payment_status', 'pending')->with('plan')->latest('id')->first(),
            'payments' => $recordedPayments->with(['user', 'plan'])->withCount('attempts')->latest()->limit(6)->get(),
            'attempts' => Attempt::with(['user', 'test', 'enrollment.plan'])->latest('started_at')->limit(6)->get(),
            'mopayReceiverSet' => PaymentSetting::mopayReceiver() !== null,
            'visitorSummary' => $analytics->quickSummary(),
        ]);
    }
}
