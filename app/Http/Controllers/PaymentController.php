<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Services\EnrollmentService;
use App\Services\Payments\DodoClient;
use App\Services\Payments\DodoException;
use App\Services\Stripe\StripeClient;
use App\Services\Stripe\StripeException;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController
{
    public function success(
        Request $request,
        StripeClient $stripe,
        DodoClient $dodo,
        EnrollmentService $enrollments,
    ): View {
        $enrollment = null;
        $dodoPaymentId = $request->string('payment_id')->toString();

        if ($dodoPaymentId !== '') {
            $enrollment = Enrollment::with('plan')
                ->where('user_id', $request->user()->id)
                ->where(fn ($query) => $query
                    ->where('provider_reference', $dodoPaymentId)
                    ->orWhere('dodo_checkout_session_id', $dodoPaymentId))
                ->first();

            if ($dodo->isConfigured()) {
                try {
                    $payment = $dodo->retrievePayment($dodoPaymentId);
                    $activated = $enrollments->activateFromDodoPayment($payment);
                    if ($activated !== null) {
                        $enrollment = $activated->load('plan');
                    }
                } catch (DodoException) {
                    // Keep the pending state; the webhook will finish the job.
                }
            }
        }

        $sessionId = $request->string('session_id')->toString();

        if ($enrollment === null && $sessionId !== '') {
            $enrollment = Enrollment::with('plan')
                ->where('user_id', $request->user()->id)
                ->where('stripe_checkout_session_id', $sessionId)
                ->first();

            // The webhook is the source of truth, but confirming here makes the
            // page correct even when the webhook is delayed (local development).
            if ($enrollment !== null && $enrollment->payment_status === 'pending' && $stripe->isConfigured()) {
                try {
                    $session = $stripe->retrieveCheckoutSession($sessionId);

                    if (($session['payment_status'] ?? null) === 'paid') {
                        $enrollment = $enrollments->activateFromCheckoutSession($session) ?? $enrollment;
                    }
                } catch (StripeException) {
                    // Keep the pending state; the webhook will finish the job.
                }
            }
        }

        return view('payment.success', [
            'title' => 'Suivi du paiement',
            'enrollment' => $enrollment,
        ]);
    }

    public function cancel(): View
    {
        return view('payment.cancel', ['title' => 'Paiement annulé']);
    }
}
