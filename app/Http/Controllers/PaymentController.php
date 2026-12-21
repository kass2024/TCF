<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Services\EnrollmentService;
use App\Services\Payments\DodoClient;
use App\Services\Payments\DodoException;
use App\Services\Payments\PaymentReconciler;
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
        PaymentReconciler $payments,
    ): View {
        $userId = $request->user()->id;
        $enrollment = null;
        $dodoPaymentId = $request->string('payment_id')->toString();
        $remote = null;

        if ($dodoPaymentId !== '') {
            $enrollment = Enrollment::with('plan')
                ->where('user_id', $userId)
                ->where(fn ($query) => $query
                    ->where('provider_reference', $dodoPaymentId)
                    ->orWhere('dodo_checkout_session_id', $dodoPaymentId)
                    ->orWhereJsonContains('metadata->mopay_previous_references', $dodoPaymentId))
                ->first();

            if ($dodo->isConfigured() && ($enrollment === null || $enrollment->payment_provider === 'dodo')) {
                try {
                    $remote = $dodo->retrievePayment($dodoPaymentId);
                    $activated = $enrollments->activateFromDodoPayment($remote);
                    if ($activated !== null && (int) $activated->user_id === (int) $userId) {
                        $enrollment = $activated->load('plan');
                    }
                } catch (DodoException) {
                    // Keep the pending state; the webhook will finish the job.
                }
            }

            // The payment can be known to Dodo before its identifier is stored locally.
            if ($enrollment === null && is_array($remote)) {
                $enrollment = $this->enrollmentFromDodoPayment($remote, $userId);
            }
        }

        $sessionId = $request->string('session_id')->toString();

        if ($enrollment === null && $sessionId !== '') {
            $enrollment = Enrollment::with('plan')
                ->where('user_id', $userId)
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

        $enrollmentId = $request->integer('enrollment');
        if ($enrollment === null && $enrollmentId > 0) {
            $enrollment = Enrollment::with('plan')
                ->where('user_id', $userId)
                ->whereKey($enrollmentId)
                ->first();
        }

        if ($enrollment !== null && $enrollment->payment_status === 'pending'
            && in_array($enrollment->payment_provider, ['dodo', 'mopay'], true)) {
            $enrollment = $payments->refresh($enrollment)->load('plan');
        }

        return view('payment.success', [
            'title' => 'Suivi du paiement',
            'enrollment' => $enrollment?->load('plan'),
        ]);
    }

    public function cancel(): View
    {
        return view('payment.cancel', ['title' => 'Paiement annulé']);
    }

    private function enrollmentFromDodoPayment(array $payment, int $userId): ?Enrollment
    {
        $query = Enrollment::with('plan')
            ->where('user_id', $userId)
            ->where('payment_provider', 'dodo');

        $sessionId = $payment['checkout_session_id'] ?? null;
        if (is_string($sessionId) && $sessionId !== '') {
            $enrollment = (clone $query)->where('dodo_checkout_session_id', $sessionId)->first();
            if ($enrollment !== null) {
                return $enrollment;
            }
        }

        $metadata = is_array($payment['metadata'] ?? null) ? $payment['metadata'] : [];
        if (isset($metadata['enrollment_id']) && ctype_digit((string) $metadata['enrollment_id'])
            && (! isset($metadata['user_id']) || (string) $metadata['user_id'] === (string) $userId)) {
            return (clone $query)->whereKey((int) $metadata['enrollment_id'])->first();
        }

        return null;
    }
}
