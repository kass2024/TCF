<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attempt;
use App\Models\Enrollment;
use App\Models\PaymentSetting;
use App\Models\Test;
use App\Models\User;
use App\Services\Payments\MopayClient;
use App\Services\Stripe\StripeClient;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(StripeClient $stripe, MopayClient $mopay): View
    {
        $stats = [
            'users' => User::count(),
            'active' => Enrollment::active()->count(),
            'pending' => Enrollment::where('payment_status', 'pending')->count(),
            'paid' => Enrollment::whereIn('payment_status', ['paid', 'partially_refunded'])->count(),
            'tests' => Test::published()->count(),
            'attempts' => Attempt::where('status', Attempt::STATUS_SUBMITTED)->count(),
        ];

        $totals = Enrollment::whereNotNull('paid_at')
            ->whereNotNull('payment_currency')
            ->whereIn('payment_status', ['paid', 'partially_refunded', 'refunded'])
            ->select('payment_currency', 'payment_mode')
            ->selectRaw('SUM(payment_amount_minor) AS collected, SUM(refunded_amount_minor) AS refunded')
            ->groupBy('payment_currency', 'payment_mode')->orderBy('payment_currency')->get();

        return view('admin.dashboard', [
            'title' => 'Administration',
            'stats' => $stats,
            'totals' => $totals,
            'payments' => Enrollment::whereNotNull('payment_provider')->with(['user', 'plan'])->withCount('attempts')->latest()->limit(6)->get(),
            'attempts' => Attempt::with(['user', 'test', 'enrollment.plan'])->latest('started_at')->limit(6)->get(),
            'stripeMode' => $stripe->paymentMode(),
            'stripeWebhook' => filled(config('services.stripe.webhook_secret')),
            'mopayReady' => $mopay->configured(),
            'mopaySettings' => PaymentSetting::find(PaymentSetting::CURRENT),
            'mopayHasCredential' => $mopay->hasCredential(),
        ]);
    }
}
