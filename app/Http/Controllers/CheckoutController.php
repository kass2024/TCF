<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\PaymentSetting;
use App\Models\Plan;
use App\Services\EnrollmentService;
use App\Services\Payments\MopayClient;
use App\Services\Payments\RwandanFrancQuote;
use App\Services\Stripe\StripeClient;
use App\Services\Stripe\StripeException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CheckoutController
{
    public function show(
        Request $request,
        Plan $plan,
        MopayClient $mopay,
        RwandanFrancQuote $quote,
    ): View|RedirectResponse {
        abort_unless($plan->active, 404);

        $member = $request->user();
        $currentEnrollment = $member?->activeEnrollment();
        if ($member?->isAdmin() || ! $plan->canBePurchased($currentEnrollment)) {
            return redirect()->route('dashboard');
        }

        $mopayAvailable = $mopay->configured() && PaymentSetting::mopayReceiver() !== null;

        return view('checkout', [
            'title' => 'Forfait '.$plan->name,
            'plan' => $plan,
            'currentEnrollment' => $currentEnrollment,
            'enrollment' => $currentEnrollment,
            'memberLayout' => $member !== null && ! $member->isAdmin(),
            'mopayAvailable' => $mopayAvailable,
            'mopayQuote' => $mopayAvailable && $member !== null ? $quote->amountFor($plan) : null,
        ]);
    }

    public function store(
        Request $request,
        Plan $plan,
        StripeClient $stripe,
        EnrollmentService $enrollments,
    ): RedirectResponse {
        abort_unless($plan->active, 404);

        $user = $request->user();
        if ($user->isAdmin() || ! $plan->canBePurchased($user->activeEnrollment())) {
            return redirect()->route('dashboard');
        }

        if (! $stripe->isConfigured()) {
            return back()->withErrors([
                'stripe' => 'Le paiement en ligne n’est pas encore activé. Ajoutez vos clés Stripe (voir docs/PRODUCTION-SETUP.md).',
            ]);
        }

        $enrollment = $enrollments->reserveCheckout($user, $plan, 'stripe', ['payment_mode' => $stripe->paymentMode()]);
        if ($enrollment === null) {
            return redirect()->route('dashboard');
        }
        if (! $enrollment->wasRecentlyCreated) {
            return $this->resume($enrollment, $plan, $stripe, $enrollments);
        }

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
                        'currency' => $enrollment->currency,
                        'unit_amount' => $enrollment->amount_cents,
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
            if (empty($session['id']) || empty($session['url'])) {
                throw new StripeException('Réponse de création de session incomplète.');
            }
        } catch (StripeException) {
            $enrollments->cancel($enrollment, 'failed');
            Log::warning('Stripe checkout failed', ['user_id' => $user->id, 'plan' => $plan->slug]);

            return back()->withErrors(['stripe' => 'Impossible de démarrer le paiement Stripe. Veuillez réessayer.']);
        }

        $enrollment->forceFill(['stripe_checkout_session_id' => $session['id'] ?? null])->save();

        return redirect()->away($session['url']);
    }

    public function resumePayment(
        Request $request,
        Enrollment $enrollment,
        StripeClient $stripe,
        EnrollmentService $enrollments,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($enrollment->user_id === $user->id && $enrollment->payment_provider === 'stripe', 404);

        if ($enrollment->payment_status !== 'pending' || ! $enrollment->stripe_checkout_session_id
            || ! $enrollment->plan->canBePurchased($user->activeEnrollment()) || ! $stripe->isConfigured()) {
            return redirect()->route('member.billing');
        }

        return $this->resume($enrollment, $enrollment->plan, $stripe, $enrollments);
    }

    private function resume(Enrollment $payment, Plan $plan, StripeClient $stripe, EnrollmentService $enrollments): RedirectResponse
    {
        if ($payment->payment_provider === 'stripe' && $payment->plan_id === $plan->id && $payment->stripe_checkout_session_id) {
            try {
                $session = $stripe->retrieveCheckoutSession($payment->stripe_checkout_session_id);
                if (($session['payment_status'] ?? null) === 'paid') {
                    $enrollments->activateFromCheckoutSession($session);
                    return redirect()->route('dashboard');
                }
                if (($session['status'] ?? null) === 'open' && isset($session['url'])) {
                    return redirect()->away($session['url']);
                }
                if (($session['status'] ?? null) === 'expired') {
                    $enrollments->cancel($payment);
                    return back()->withErrors(['stripe' => 'La session précédente a expiré. Vous pouvez réessayer.']);
                }
            } catch (StripeException) {
                // Keep the existing transaction available for reconciliation.
            }
        }

        return redirect()->route('member.billing')->with('status', 'Un paiement est déjà en attente. Vérifiez son statut avant de payer à nouveau.');
    }
}
