<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\User;

class EnrollmentService
{
    public function startPending(User $user, Plan $plan): Enrollment
    {
        return $user->enrollments()->create([
            'plan_id' => $plan->id,
            'status' => Enrollment::STATUS_PENDING,
            'amount_cents' => $plan->price_cents,
            'currency' => $plan->currency,
            'metadata' => ['group' => $plan->group_key],
        ]);
    }

    public function activate(Enrollment $enrollment, array $stripe = []): Enrollment
    {
        $plan = $enrollment->plan;
        $startsAt = now();
        $expiresAt = $plan->duration_days > 0 ? $startsAt->copy()->addDays($plan->duration_days) : null;

        $enrollment->forceFill(array_merge([
            'status' => Enrollment::STATUS_ACTIVE,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
        ], array_filter($stripe, fn ($value) => $value !== null)))->save();

        return $enrollment->refresh();
    }

    /**
     * Activate the pending enrollment attached to a paid Stripe Checkout session.
     */
    public function activateFromCheckoutSession(array $session): ?Enrollment
    {
        $enrollment = Enrollment::where('stripe_checkout_session_id', $session['id'] ?? '')->first();

        if ($enrollment === null && isset($session['metadata']['enrollment_id'])) {
            $enrollment = Enrollment::find($session['metadata']['enrollment_id']);
        }

        if ($enrollment === null && isset($session['metadata']['user_id'], $session['metadata']['plan_id'])) {
            $user = User::find($session['metadata']['user_id']);
            $plan = Plan::find($session['metadata']['plan_id']);

            if ($user !== null && $plan !== null) {
                $enrollment = $user->enrollments()->create([
                    'plan_id' => $plan->id,
                    'status' => Enrollment::STATUS_PENDING,
                    'amount_cents' => $plan->price_cents,
                    'currency' => $plan->currency,
                ]);
                $enrollment->forceFill(['stripe_checkout_session_id' => $session['id'] ?? null])->save();
            }
        }

        if ($enrollment === null) {
            return null;
        }

        if ($enrollment->isCurrentlyActive()) {
            return $enrollment;
        }

        return $this->activate($enrollment, [
            'stripe_payment_intent_id' => $session['payment_intent'] ?? null,
            'stripe_customer_id' => $session['customer'] ?? null,
        ]);
    }

    public function cancel(Enrollment $enrollment): void
    {
        if ($enrollment->status === Enrollment::STATUS_PENDING) {
            $enrollment->forceFill(['status' => Enrollment::STATUS_CANCELLED])->save();
        }
    }

    public function refundByPaymentIntent(?string $paymentIntentId): void
    {
        if ($paymentIntentId === null) {
            return;
        }

        Enrollment::where('stripe_payment_intent_id', $paymentIntentId)
            ->where('status', Enrollment::STATUS_ACTIVE)
            ->update(['status' => Enrollment::STATUS_REFUNDED]);
    }

    public function activeFor(User $user): ?Enrollment
    {
        return $user->activeEnrollment();
    }
}
