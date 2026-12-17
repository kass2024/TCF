<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Services\EnrollmentService;
use App\Services\Stripe\StripeClient;
use App\Services\Stripe\StripeException;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController
{
    public function success(Request $request, StripeClient $stripe, EnrollmentService $enrollments): View
    {
        $sessionId = $request->string('session_id')->toString();
        $enrollment = null;

        if ($sessionId !== '') {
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
            'title' => 'Suivi du paiement Stripe',
            'enrollment' => $enrollment,
        ]);
    }

    public function cancel(): View
    {
        return view('payment.cancel', ['title' => 'Paiement annulé']);
    }
}
