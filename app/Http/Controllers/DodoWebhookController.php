<?php

namespace App\Http\Controllers;

use App\Models\DodoEvent;
use App\Services\EnrollmentService;
use App\Services\Payments\DodoClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DodoWebhookController
{
    public function __invoke(Request $request, DodoClient $dodo, EnrollmentService $enrollments): JsonResponse
    {
        $payload = $request->getContent();
        $webhookId = $request->header('webhook-id');

        if (! $dodo->verifyWebhookSignature(
            $payload,
            $webhookId,
            $request->header('webhook-timestamp'),
            $request->header('webhook-signature'),
        )) {
            Log::warning('Rejected Dodo Payments webhook with invalid signature', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Signature invalide.'], 400);
        }

        $event = json_decode($payload, true);

        if (! is_array($event) || ! isset($event['type']) || ! is_array($event['data'] ?? null)) {
            return response()->json(['message' => 'Événement invalide.'], 400);
        }

        $stored = DodoEvent::firstOrCreate(
            ['webhook_id' => (string) $webhookId],
            ['type' => (string) $event['type'], 'payload' => $event],
        );

        if ($stored->processed_at !== null) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        $data = $event['data'];

        try {
            if ($event['type'] === 'payment.succeeded') {
                $activated = $enrollments->activateFromDodoPayment($data);
                if ($activated === null) {
                    Log::warning('Dodo payment succeeded without a matching pending enrollment', [
                        'payment_id' => $data['payment_id'] ?? null,
                        'checkout_session_id' => $data['checkout_session_id'] ?? null,
                    ]);
                }
            } else {
                match ($event['type']) {
                    'payment.failed' => $enrollments->cancelDodoPayment($data, 'failed'),
                    'payment.cancelled' => $enrollments->cancelDodoPayment($data, 'cancelled'),
                    'refund.succeeded' => ($data['status'] ?? 'succeeded') === 'succeeded'
                        ? $enrollments->refundByDodoPayment(
                            is_string($data['payment_id'] ?? null) ? $data['payment_id'] : null,
                            isset($data['amount']) && is_numeric($data['amount']) ? (int) $data['amount'] : null,
                            is_string($data['currency'] ?? null) ? $data['currency'] : null,
                            (bool) ($data['is_partial'] ?? true),
                        )
                        : null,
                    default => null,
                };
            }

            $stored->forceFill(['processed_at' => now()])->save();
        } catch (\Throwable $exception) {
            Log::error('Dodo Payments webhook processing failed', [
                'webhook_id' => $webhookId,
                'type' => $event['type'],
                'message' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Traitement impossible.'], 500);
        }

        return response()->json(['received' => true]);
    }
}
