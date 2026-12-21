<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\PaymentSetting;
use App\Models\Plan;
use App\Services\EnrollmentService;
use App\Services\Payments\MopayClient;
use App\Services\Payments\PaymentReconciler;
use App\Services\Payments\RwandanFrancQuote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MopayCheckoutController
{
    public function store(Request $request, Plan $plan, MopayClient $mopay, RwandanFrancQuote $quote, EnrollmentService $enrollments): RedirectResponse
    {
        abort_unless($plan->active, 404);
        $user = $request->user();
        if ($user->isAdmin() || ! $plan->canBePurchased($user->activeEnrollment())) {
            return redirect()->route('dashboard');
        }

        $receiver = PaymentSetting::mopayReceiver();
        if (! $mopay->configured() || $receiver === null) {
            return back()->withErrors(['mopay' => 'Le paiement MoPay est temporairement indisponible.']);
        }

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'quote_rwf' => ['required', 'integer', 'min:1'],
        ]);
        $phone = MopayClient::normalizeMsisdn($data['phone']);
        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => 'Saisissez un numéro Mobile Money du Rwanda.']);
        }

        $amount = $quote->amountFor($plan);
        if ($amount === null || (int) $data['quote_rwf'] !== $amount) {
            return back()->withErrors(['mopay' => 'Le montant en RWF a changé ou le taux est indisponible. Vérifiez le nouveau montant avant de continuer.']);
        }

        $payment = $enrollments->reserveCheckout($user, $plan, 'mopay', [
            'payment_mode' => 'live',
            'payment_currency' => 'rwf',
            'payment_amount_minor' => $amount,
            'provider_reference' => 'TCF_'.Str::upper((string) Str::ulid()),
            'metadata' => ['group' => $plan->group_key, 'mopay_receiver' => $receiver],
        ]);

        if ($payment === null) {
            return redirect()->route('dashboard');
        }
        if (! $payment->wasRecentlyCreated) {
            if ($payment->payment_provider !== 'mopay' || $payment->plan_id !== $plan->id) {
                return redirect()->route('member.billing')->with('status', 'Un paiement est déjà en attente. Vérifiez son statut avant de payer à nouveau.');
            }

            return redirect()->route('mopay.payment', $payment);
        }
        $status = $mopay->start($payment, $phone);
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

    public function status(Request $request, Enrollment $enrollment, PaymentReconciler $payments): JsonResponse
    {
        $this->authorizePayment($request, $enrollment);
        $payment = $payments->refresh($enrollment);

        return response()->json([
            'status' => $payment->payment_status,
        ])->header('Cache-Control', 'no-store');
    }

    private function authorizePayment(Request $request, Enrollment $payment): void
    {
        abort_unless($payment->payment_provider === 'mopay' && $payment->user_id === $request->user()->id, 404);
    }
}
