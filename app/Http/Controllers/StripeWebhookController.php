<?php

namespace App\Http\Controllers;

use App\Models\StripeEvent;
use App\Services\EnrollmentService;
use App\Services\Stripe\StripeClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StripeWebhookController
{
    public function __invoke(Request $request, StripeClient $stripe, EnrollmentService $enrollments): JsonResponse
    {
        $payload = $request->getContent();

        if (! $stripe->verifyWebhookSignature($payload, $request->header('Stripe-Signature'))) {
            Log::warning('Rejected Stripe webhook with invalid signature', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Signature invalide.'], 400);
        }

        $event = json_decode($payload, true);

        if (! is_array($event) || ! isset($event['id'], $event['type'])) {
            return response()->json(['message' => 'Événement invalide.'], 400);
        }

        $stored = StripeEvent::firstOrCreate(
            ['stripe_event_id' => $event['id']],
            ['type' => $event['type'], 'payload' => $event],
        );

        if ($stored->processed_at !== null) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        $object = $event['data']['object'] ?? [];

        try {
            match ($event['type']) {
                'checkout.session.completed' => $this->onCheckoutCompleted($object, $enrollments),
                'checkout.session.async_payment_succeeded' => $this->activate($object, $enrollments),
                'checkout.session.expired' => $this->onCheckoutExpired($object, $enrollments),
                'checkout.session.async_payment_failed' => $this->onCheckoutExpired($object, $enrollments, 'failed'),
                'charge.refunded' => $enrollments->refundByPaymentIntent($object['payment_intent'] ?? null, $object['amount_refunded'] ?? null, $object['currency'] ?? null),
                default => null,
            };

            $stored->forceFill(['processed_at' => now()])->save();
        } catch (\Throwable $exception) {
            Log::error('Stripe webhook processing failed', [
                'event_id' => $event['id'],
                'type' => $event['type'],
                'message' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Traitement impossible.'], 500);
        }

        return response()->json(['received' => true]);
    }

    private function onCheckoutCompleted(array $session, EnrollmentService $enrollments): void
    {
        if (($session['payment_status'] ?? null) !== 'paid') {
            return;
        }

        $this->activate($session, $enrollments);
    }

    private function activate(array $session, EnrollmentService $enrollments): void
    {
        $enrollments->activateFromCheckoutSession($session);
    }

    private function onCheckoutExpired(array $session, EnrollmentService $enrollments, string $reason = 'cancelled'): void
    {
        $enrollment = \App\Models\Enrollment::where('stripe_checkout_session_id', $session['id'] ?? '')->first();

        if ($enrollment !== null) {
            $enrollments->cancel($enrollment, $reason);
        }
    }
}
