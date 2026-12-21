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
        private DodoClient $dodo,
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

        if ($payment->payment_provider === 'dodo' && $this->dodo->isConfigured()) {
            try {
                if ($payment->dodo_checkout_session_id) {
                    $session = $this->dodo->retrieveCheckoutSession($payment->dodo_checkout_session_id);
                    $status = $session['payment_status'] ?? null;
                    $paymentId = $session['payment_id'] ?? $payment->provider_reference;

                    if ($status === 'succeeded' && is_string($paymentId) && $paymentId !== '') {
                        $remote = $this->dodo->retrievePayment($paymentId);

                        return $this->enrollments->activateFromDodoPayment($remote) ?? $payment->refresh();
                    }
                    if (in_array($status, ['failed', 'cancelled'], true)) {
                        $this->enrollments->cancel($payment, $status === 'failed' ? 'failed' : 'cancelled');
                    }

                    return $payment->refresh();
                }

                if ($payment->provider_reference) {
                    $remote = $this->dodo->retrievePayment($payment->provider_reference);
                    $status = strtolower((string) ($remote['status'] ?? ''));

                    if ($status === 'succeeded') {
                        return $this->enrollments->activateFromDodoPayment($remote) ?? $payment->refresh();
                    }
                    if (in_array($status, ['failed', 'cancelled'], true)) {
                        $this->enrollments->cancel($payment, $status === 'failed' ? 'failed' : 'cancelled');
                    }
                }
            } catch (DodoException) {
                // Keep the existing transaction available for the next reconciliation.
            }
        }

        if ($payment->payment_provider === 'mopay' && $payment->provider_reference) {
            $status = $this->mopay->status($payment);
            if ($status === 'paid') {
                $this->payoutMopayReceiver($payment);
                return $this->enrollments->settleMopay($payment);
            }
            if ($status === 'failed') {
                $this->enrollments->cancel($payment, 'failed');
            }
        }

        return $payment->refresh();
    }

    private function payoutMopayReceiver(Enrollment $payment): void
    {
        $metadata = $payment->metadata ?? [];
        if (! is_string($metadata['mopay_receiver'] ?? null) || $metadata['mopay_receiver'] === '') {
            return;
        }
        if (($metadata['mopay_transfer_status'] ?? null) === 'paid') {
            return;
        }

        $amount = $this->mopay->lastNetAmount() ?? (int) ($payment->payment_amount_minor ?? 0);
        if ($amount <= 0) {
            return;
        }

        $reference = is_string($metadata['mopay_transfer_reference'] ?? null)
            && $metadata['mopay_transfer_reference'] !== ''
            ? $metadata['mopay_transfer_reference']
            : 'TCFR'.strtoupper((string) \Illuminate\Support\Str::ulid());

        $metadata['mopay_transfer_reference'] = $reference;
        $metadata['mopay_transfer_amount'] = $amount;

        if (! isset($metadata['mopay_transfer_requested_at'])) {
            $metadata['mopay_transfer_requested_at'] = now()->toIso8601String();
            $payment->forceFill(['metadata' => $metadata])->save();

            $status = $this->mopay->transferToReceiver($payment, $amount, $reference);
            $metadata['mopay_transfer_status'] = $status;

            if ($status !== 'paid') {
                \Illuminate\Support\Facades\Log::warning('MoPay receiver transfer did not complete.', [
                    'reference' => $payment->provider_reference,
                    'transfer_reference' => $reference,
                    'amount' => $amount,
                    'status' => $status,
                ]);
            }
        }

        $payment->forceFill(['metadata' => $metadata])->save();
    }
}
