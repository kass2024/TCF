<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Services\EnrollmentService;
use App\Services\Stripe\StripeClient;
use App\Services\Stripe\StripeException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CheckoutController
{
    public function store(
        Request $request,
        Plan $plan,
        StripeClient $stripe,
        EnrollmentService $enrollments,
    ): RedirectResponse {
        abort_unless($plan->active, 404);

        if (! $stripe->isConfigured()) {
            return back()->withErrors([
                'stripe' => 'Le paiement en ligne n’est pas encore activé. Ajoutez vos clés Stripe (voir docs/PRODUCTION-SETUP.md).',
            ]);
        }

        $user = $request->user();
        $enrollment = $enrollments->startPending($user, $plan, 'stripe', ['payment_mode' => $stripe->paymentMode()]);

        try {
            $session = $stripe->createCheckoutSession([
                'mode' => 'payment',
                'customer_email' => $user->email,
                'client_reference_id' => (string) $user->id,
                'success_url' => route('payment.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('payment.cancel'),
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => $plan->currency,
                        'unit_amount' => $plan->price_cents,
                        'product_data' => [
                            'name' => $plan->name,
                            'description' => 'Réussir TCF Canada — '.$plan->group_key,
                        ],
                    ],
                ]],
                'metadata' => [
                    'user_id' => (string) $user->id,
                    'plan_id' => (string) $plan->id,
                    'enrollment_id' => (string) $enrollment->id,
                ],
                'payment_intent_data' => [
                    'metadata' => [
                        'user_id' => (string) $user->id,
                        'enrollment_id' => (string) $enrollment->id,
                    ],
                ],
            ]);
        } catch (StripeException $exception) {
            $enrollments->cancel($enrollment, 'failed');
            Log::warning('Stripe checkout failed', ['user_id' => $user->id, 'plan' => $plan->slug]);

            return back()->withErrors(['stripe' => 'Impossible de démarrer le paiement Stripe. Veuillez réessayer.']);
        }

        $enrollment->forceFill(['stripe_checkout_session_id' => $session['id'] ?? null])->save();

        return redirect()->away($session['url']);
    }
}
