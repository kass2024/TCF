<?php

namespace App\Services\Payments;

use App\Models\Enrollment;
use App\Services\EnrollmentService;
use App\Services\Stripe\StripeClient;
use App\Services\Stripe\StripeException;

class PaymentReconciler
{
    public function __construct(
        private StripeClient $stripe,
        private MopayClient $mopay,
        private EnrollmentService $enrollments,
    ) {}

    public function refresh(Enrollment $payment): Enrollment
    {
        if ($payment->payment_status !== 'pending') {
            return $payment;
        }

        if ($payment->payment_provider === 'stripe' && $payment->stripe_checkout_session_id && $this->stripe->isConfigured()) {
            try {
                $session = $this->stripe->retrieveCheckoutSession($payment->stripe_checkout_session_id);
            } catch (StripeException) {
                return $payment;
            }
            if (($session['payment_status'] ?? null) === 'paid') {
                return $this->enrollments->activateFromCheckoutSession($session) ?? $payment;
            }
            if (($session['status'] ?? null) === 'expired') {
                $this->enrollments->cancel($payment);
            }
        }

        if ($payment->payment_provider === 'mopay' && $payment->provider_reference) {
            $status = $this->mopay->status($payment);
            if ($status === 'paid') {
                return $this->enrollments->settleMopay($payment);
            }
            if ($status === 'failed') {
                $this->enrollments->cancel($payment, 'failed');
            }
        }

        return $payment->refresh();
    }
}
