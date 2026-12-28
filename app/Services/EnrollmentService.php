<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\User;
use App\Services\Invoices\InvoiceService;
use App\Services\Payments\DodoClient;
use App\Services\Referrals\ReferralService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EnrollmentService
{
    public function __construct(
        private readonly FormationLessonService $lessons,
        private readonly ReferralService $referrals,
        private readonly InvoiceService $invoices,
        private readonly DodoClient $dodo,
    ) {
    }

    public function reserveCheckout(User $user, Plan $plan, string $provider, array $payment): ?Enrollment
    {
        return DB::transaction(function () use ($user, $plan, $provider, $payment): ?Enrollment {
            $user = $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $current = $user->activeEnrollment();
            if ($user->isAdmin() || ! $plan->canBePurchased($current)) {
                return null;
            }

            $pending = $user->enrollments()->openPayment()
                ->when($current === null, fn ($query) => $query->whereNotNull('upgrade_from_id'))
                ->latest('id')->first();

            if ($pending === null && $current === null) {
                $pending = $user->enrollments()->awaitingPayment()->where('plan_id', $plan->id)
                    ->where('payment_provider', $provider)->latest('id')->first();
            }

            return $pending ?? $this->startPending($user, $plan, $provider, [
                ...$payment,
                'upgrade_from_id' => $current?->id,
            ]);
        }, 3);
    }

    public function startPending(User $user, Plan $plan, string $provider = 'stripe', array $payment = []): Enrollment
    {
        return $user->enrollments()->create([
            'plan_id' => $plan->id,
            'status' => Enrollment::STATUS_PENDING,
            'amount_cents' => $plan->price_cents,
            'currency' => $plan->currency,
            'payment_provider' => $provider,
            'payment_status' => 'pending',
            'payment_currency' => $plan->currency,
            'payment_amount_minor' => $plan->price_cents,
            ...$this->lessons->snapshotFor($plan),
            ...$payment,
            'metadata' => [
                'group' => $plan->group_key,
                ...($payment['metadata'] ?? []),
                'duration_days' => $plan->duration_days,
            ],
        ]);
    }

    public function activate(Enrollment $enrollment): Enrollment
    {
        $startsAt = now();
        $duration = $enrollment->metadata['duration_days'] ?? $enrollment->plan->duration_days;
        $snapshot = $enrollment->lessons_total === null ? $this->lessons->snapshotFor($enrollment->plan) : [];
        $enrollment->forceFill([
            'status' => Enrollment::STATUS_ACTIVE,
            'starts_at' => $startsAt,
            'expires_at' => $duration > 0 ? $startsAt->copy()->addDays($duration) : null,
            ...$snapshot,
        ])->save();

        return $enrollment;
    }

    public function activateFromCheckoutSession(array $session): ?Enrollment
    {
        $reference = $session['id'] ?? null;
        if (($session['payment_status'] ?? null) !== 'paid' || ! is_string($reference) || $reference === '') {
            return null;
        }

        return DB::transaction(function () use ($session, $reference): ?Enrollment {
            $enrollment = Enrollment::where('stripe_checkout_session_id', $reference)->lockForUpdate()->first();
            $metadata = $session['metadata'] ?? [];
            if ($enrollment === null && isset($metadata['enrollment_id'], $metadata['plan_id'], $metadata['user_id'])) {
                $enrollment = Enrollment::whereKey($metadata['enrollment_id'])
                    ->where('user_id', $metadata['user_id'])
                    ->where('plan_id', $metadata['plan_id'])
                    ->where('payment_provider', 'stripe')
                    ->whereNull('stripe_checkout_session_id')
                    ->lockForUpdate()->first();
            }

            if ($enrollment === null || ($enrollment->payment_provider !== null && $enrollment->payment_provider !== 'stripe')
                || ($session['amount_total'] ?? null) !== ($enrollment->payment_amount_minor ?? $enrollment->amount_cents)
                || ($session['currency'] ?? null) !== ($enrollment->payment_currency ?? $enrollment->currency)
                || (isset($metadata['user_id']) && (string) $metadata['user_id'] !== (string) $enrollment->user_id)
                || (isset($metadata['plan_id']) && (string) $metadata['plan_id'] !== (string) $enrollment->plan_id)
                || (isset($metadata['enrollment_id']) && (string) $metadata['enrollment_id'] !== (string) $enrollment->id)) {
                return null;
            }

            return $this->settle($enrollment, [
                'payment_provider' => 'stripe',
                'payment_mode' => isset($session['livemode']) ? ($session['livemode'] ? 'live' : 'test') : $enrollment->payment_mode,
                'stripe_checkout_session_id' => $reference,
                'stripe_payment_intent_id' => $session['payment_intent'] ?? $enrollment->stripe_payment_intent_id,
                'stripe_customer_id' => $session['customer'] ?? $enrollment->stripe_customer_id,
            ]);
        }, 3);
    }

    public function activateFromDodoPayment(array $payment): ?Enrollment
    {
        $paymentId = $payment['payment_id'] ?? null;
        $status = strtolower((string) ($payment['status'] ?? ''));

        if ($status !== 'succeeded' || ! is_string($paymentId) || $paymentId === '') {
            return null;
        }

        $metadata = is_array($payment['metadata'] ?? null) ? $payment['metadata'] : [];

        return DB::transaction(function () use ($payment, $paymentId, $metadata): ?Enrollment {
            $enrollment = $this->findDodoEnrollment($payment, $metadata, true);

            if ($enrollment === null || ($enrollment->payment_provider !== null && $enrollment->payment_provider !== 'dodo')) {
                return null;
            }

            $amount = $payment['total_amount'] ?? null;
            $currency = strtoupper((string) ($payment['currency'] ?? ''));
            $expectedAmount = (int) ($enrollment->payment_amount_minor ?? $enrollment->amount_cents);
            $expectedCurrency = strtoupper((string) ($enrollment->payment_currency ?? $enrollment->currency));

            // Dodo Payments is the Merchant of Record and may add sales tax/VAT
            // on top of the listed base price, so the collected total can be higher.
            // With adaptive currency the customer can also pay in a local currency,
            // in which case the payment must match the plan's Dodo product.
            $sameCurrencyPaid = is_numeric($amount) && (int) $amount >= $expectedAmount && $currency === $expectedCurrency;
            $localCurrencyPaid = is_numeric($amount) && (int) $amount > 0 && $currency !== ''
                && $this->dodoPaymentMatchesProduct($payment, $enrollment->plan);

            if ((! $sameCurrencyPaid && ! $localCurrencyPaid)
                || (isset($metadata['user_id']) && (string) $metadata['user_id'] !== (string) $enrollment->user_id)
                || (isset($metadata['plan_id']) && (string) $metadata['plan_id'] !== (string) $enrollment->plan_id)
                || (isset($metadata['enrollment_id']) && (string) $metadata['enrollment_id'] !== (string) $enrollment->id)) {
                return null;
            }

            $sessionId = $payment['checkout_session_id'] ?? null;

            return $this->settle($enrollment, [
                'payment_provider' => 'dodo',
                'payment_mode' => $this->dodoMode(),
                'payment_amount_minor' => (int) $amount,
                'payment_currency' => $currency,
                'provider_reference' => $paymentId,
                'dodo_checkout_session_id' => is_string($sessionId) && $sessionId !== ''
                    ? $sessionId
                    : $enrollment->dodo_checkout_session_id,
            ]);
        }, 3);
    }

    public function cancelDodoPayment(array $payment, string $reason = 'cancelled'): void
    {
        $metadata = is_array($payment['metadata'] ?? null) ? $payment['metadata'] : [];
        $enrollment = $this->findDodoEnrollment($payment, $metadata);

        if ($enrollment === null || $enrollment->payment_provider !== 'dodo') {
            return;
        }

        $sessionId = $payment['checkout_session_id'] ?? null;
        if (is_string($sessionId) && $sessionId !== '' && $enrollment->dodo_checkout_session_id
            && $enrollment->dodo_checkout_session_id !== $sessionId) {
            return;
        }

        if ($enrollment->payment_status === 'pending') {
            $this->cancel($enrollment, $reason);
        }
    }

    public function refundByDodoPayment(?string $paymentId, ?int $amountMinor, ?string $currency, bool $isPartial = true): void
    {
        if (! is_string($paymentId) || $paymentId === '' || ! is_string($currency) || $currency === '') {
            return;
        }

        if ($isPartial && ($amountMinor === null || $amountMinor <= 0)) {
            return;
        }

        DB::transaction(function () use ($paymentId, $amountMinor, $currency, $isPartial): void {
            $payment = Enrollment::where('provider_reference', $paymentId)
                ->where('payment_provider', 'dodo')
                ->lockForUpdate()->first();

            if ($payment === null || strtoupper($currency) !== strtoupper((string) ($payment->payment_currency ?? $payment->currency))) {
                return;
            }

            $total = (int) ($payment->payment_amount_minor ?? $payment->amount_cents);
            if ($total <= 0) {
                return;
            }

            $refunded = $isPartial
                ? min($total, (int) $payment->refunded_amount_minor + (int) $amountMinor)
                : $total;
            $full = ! $isPartial || $refunded >= $total;

            $payment->forceFill([
                'payment_provider' => 'dodo',
                'payment_currency' => strtoupper($currency),
                'payment_amount_minor' => $total,
                'paid_at' => $payment->paid_at ?? $payment->starts_at,
                'payment_status' => $full ? 'refunded' : 'partially_refunded',
                'refunded_amount_minor' => $refunded,
                'status' => $full ? Enrollment::STATUS_REFUNDED : $payment->status,
            ])->save();

            $this->referrals->reverseForEnrollment($payment);
        }, 3);
    }

    public function settleMopay(Enrollment $enrollment): Enrollment
    {
        return DB::transaction(function () use ($enrollment): Enrollment {
            $payment = Enrollment::whereKey($enrollment->id)->where('payment_provider', 'mopay')->lockForUpdate()->firstOrFail();

            return $this->settle($payment, []);
        }, 3);
    }

    private function dodoPaymentMatchesProduct(array $payment, ?Plan $plan): bool
    {
        if ($plan === null) {
            return false;
        }

        $expectedProduct = $this->dodo->productIdFor($plan);
        if ($expectedProduct === null) {
            return false;
        }

        $cart = $payment['product_cart'] ?? null;
        if (! is_array($cart)) {
            return false;
        }

        foreach ($cart as $item) {
            if (is_array($item)
                && is_string($item['product_id'] ?? null)
                && $item['product_id'] === $expectedProduct
                && (int) ($item['quantity'] ?? 0) >= 1) {
                return true;
            }
        }

        return false;
    }

    private function findDodoEnrollment(array $payment, array $metadata, bool $forUpdate = false): ?Enrollment
    {
        $query = Enrollment::query();
        if ($forUpdate) {
            $query->lockForUpdate();
        }

        $sessionId = $payment['checkout_session_id'] ?? null;
        if (is_string($sessionId) && $sessionId !== '') {
            $enrollment = (clone $query)->where('dodo_checkout_session_id', $sessionId)->first();
            if ($enrollment !== null) {
                return $enrollment;
            }
        }

        $paymentId = $payment['payment_id'] ?? null;
        if (is_string($paymentId) && $paymentId !== '') {
            $enrollment = (clone $query)->where('provider_reference', $paymentId)->first();
            if ($enrollment !== null) {
                return $enrollment;
            }
        }

        if (isset($metadata['enrollment_id'], $metadata['user_id'], $metadata['plan_id'])) {
            return (clone $query)->whereKey($metadata['enrollment_id'])
                ->where('user_id', $metadata['user_id'])
                ->where('plan_id', $metadata['plan_id'])
                ->where('payment_provider', 'dodo')
                ->first();
        }

        return null;
    }

    private function dodoMode(): ?string
    {
        $key = trim((string) config('services.dodo.api_key'));

        return match (true) {
            str_starts_with($key, 'dodo_test_') => 'test',
            str_starts_with($key, 'dodo_live_') => 'live',
            default => null,
        };
    }

    private function settle(Enrollment $payment, array $details): Enrollment
    {
        if (in_array($payment->payment_status, ['paid', 'partially_refunded', 'refunded'], true)) {
            return $payment;
        }

        $payment->forceFill([
            'payment_status' => 'paid',
            'payment_amount_minor' => $payment->payment_amount_minor ?? $payment->amount_cents,
            'payment_currency' => $payment->payment_currency ?? $payment->currency,
            'paid_at' => now(),
            ...$details,
        ])->save();

        $payment = $payment->status === Enrollment::STATUS_PENDING || ($payment->status === Enrollment::STATUS_CANCELLED && $payment->starts_at === null)
            ? $this->activate($payment)
            : $payment;

        $this->referrals->rewardForEnrollment($payment);

        try {
            $this->invoices->email($payment);
        } catch (\Throwable $exception) {
            Log::warning('Payment invoice generation or email failed', [
                'enrollment_id' => $payment->id,
                'message' => $exception->getMessage(),
            ]);
        }

        return $payment;
    }

    public function cancel(Enrollment $enrollment, string $reason = 'cancelled'): void
    {
        DB::transaction(function () use ($enrollment, $reason): void {
            $payment = Enrollment::lockForUpdate()->findOrFail($enrollment->id);
            if ($payment->payment_status !== null && $payment->payment_status !== 'pending') {
                return;
            }

            $payment->payment_status = $reason;
            if ($payment->status === Enrollment::STATUS_PENDING) {
                $payment->status = Enrollment::STATUS_CANCELLED;
            }
            $payment->save();
        }, 3);
    }

    public function refundByPaymentIntent(?string $paymentIntentId, ?int $amountMinor, ?string $currency): void
    {
        if ($paymentIntentId === null || $amountMinor === null || $amountMinor <= 0) {
            return;
        }

        DB::transaction(function () use ($paymentIntentId, $amountMinor, $currency): void {
            $payment = Enrollment::where('stripe_payment_intent_id', $paymentIntentId)->lockForUpdate()->first();
            if ($payment === null || $currency !== ($payment->payment_currency ?? $payment->currency)) {
                return;
            }

            $total = $payment->payment_amount_minor ?? $payment->amount_cents;
            $refunded = max($payment->refunded_amount_minor, min($total, $amountMinor));
            $full = $refunded >= $total;

            $payment->forceFill([
                'payment_provider' => 'stripe',
                'payment_currency' => $currency,
                'payment_amount_minor' => $total,
                'paid_at' => $payment->paid_at ?? $payment->starts_at,
                'payment_status' => $full ? 'refunded' : 'partially_refunded',
                'refunded_amount_minor' => $refunded,
                'status' => $full ? Enrollment::STATUS_REFUNDED : $payment->status,
            ])->save();

            $this->referrals->reverseForEnrollment($payment);
        }, 3);
    }

    public function activeFor(User $user): ?Enrollment
    {
        return $user->activeEnrollment();
    }
}
