<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Services\EnrollmentService;
use App\Services\Payments\MopayClient;
use App\Services\Payments\PaymentReconciler;
use App\Services\Payments\RwandanFrancQuote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MopayCheckoutController
{
    public function store(Request $request, Plan $plan, MopayClient $mopay, RwandanFrancQuote $quote, EnrollmentService $enrollments): RedirectResponse
    {
        abort_unless($plan->active, 404);
        if (! $mopay->configured()) {
            return back()->withErrors(['mopay' => 'Le paiement MoPay est temporairement indisponible.']);
        }

        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^(?:\+?250|0)?7\d{8}$/'],
            'quote_rwf' => ['required', 'integer', 'min:1'],
        ]);
        $amount = $quote->amountFor($plan);
        if ($amount === null || (int) $data['quote_rwf'] !== $amount) {
            return back()->withErrors(['mopay' => 'Le montant en RWF a changé ou le taux est indisponible. Vérifiez le nouveau montant avant de continuer.']);
        }

        $user = $request->user();
        $payment = DB::transaction(function () use ($user, $plan, $amount, $enrollments): Enrollment {
            $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $pending = $user->enrollments()->where('plan_id', $plan->id)
                ->where('payment_provider', 'mopay')->where('payment_status', 'pending')->latest()->first();

            return $pending ?? $enrollments->startPending($user, $plan, 'mopay', [
                'payment_mode' => 'live',
                'payment_currency' => 'rwf',
                'payment_amount_minor' => $amount,
                'provider_reference' => 'TCF_'.Str::upper((string) Str::ulid()),
            ]);
        }, 3);

        if (! $payment->wasRecentlyCreated) {
            return redirect()->route('mopay.payment', $payment);
        }
        $status = $mopay->start($payment, '250'.substr($data['phone'], -9));
        if ($status === 'failed') {
            $enrollments->cancel($payment, 'failed');
        }

        return redirect()->route('mopay.payment', $payment);
    }

    public function show(Request $request, Enrollment $enrollment): View
    {
        $this->authorizePayment($request, $enrollment);

        return view('payment.mopay', ['title' => 'Suivi du paiement MoPay', 'payment' => $enrollment->load('plan')]);
    }

    public function refresh(Request $request, Enrollment $enrollment, PaymentReconciler $payments): RedirectResponse
    {
        $this->authorizePayment($request, $enrollment);
        $payments->refresh($enrollment);

        return redirect()->route('mopay.payment', $enrollment);
    }

    private function authorizePayment(Request $request, Enrollment $payment): void
    {
        abort_unless($payment->payment_provider === 'mopay' && $payment->user_id === $request->user()->id, 404);
    }
}
