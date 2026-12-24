<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\PaymentSetting;
use App\Services\Analytics\VisitorGeoService;
use App\Models\Plan;
use App\Services\EnrollmentService;
use App\Services\Payments\DodoClient;
use App\Services\Payments\DodoException;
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
        DodoClient $dodo,
        VisitorGeoService $geo,
    ): View|RedirectResponse {
        abort_unless($plan->active, 404);

        $member = $request->user();
        $currentEnrollment = $member?->activeEnrollment();
        if ($member?->isAdmin() || ! $plan->canBePurchased($currentEnrollment)) {
            return redirect()->route('dashboard');
        }

        $mopayRegionAllowed = $geo->isInRwanda($request->ip());
        $mopayAvailable = $mopayRegionAllowed && $mopay->configured() && PaymentSetting::mopayReceiver() !== null;
        $dodoAvailable = $dodo->isConfigured() && $dodo->productIdFor($plan) !== null;

        return view('checkout', [
            'title' => 'Forfait '.$plan->name,
            'plan' => $plan,
            'currentEnrollment' => $currentEnrollment,
            'enrollment' => $currentEnrollment,
            'memberLayout' => $member !== null && ! $member->isAdmin(),
            'mopayVisible' => $mopayRegionAllowed,
            'mopayAvailable' => $mopayAvailable,
            'mopayQuote' => $mopayAvailable && $member !== null ? $quote->amountFor($plan) : null,
            'dodoAvailable' => $dodoAvailable,
        ]);
    }

    public function store(
        Request $request,
        Plan $plan,
        DodoClient $dodo,
        EnrollmentService $enrollments,
    ): RedirectResponse {
        abort_unless($plan->active, 404);

        $user = $request->user();
        if ($user->isAdmin() || ! $plan->canBePurchased($user->activeEnrollment())) {
            return redirect()->route('dashboard');
        }

        if (! $dodo->isConfigured()) {
            return back()->withErrors([
                'dodo' => 'Le paiement en ligne n’est pas encore activé. Ajoutez vos clés Dodo Payments.',
            ]);
        }

        $enrollment = $enrollments->reserveCheckout($user, $plan, 'dodo', ['payment_mode' => $dodo->paymentMode()]);
        if ($enrollment === null) {
            return redirect()->route('dashboard');
        }

        if (! $enrollment->wasRecentlyCreated
            && ($enrollment->payment_provider !== 'dodo' || $enrollment->plan_id !== $plan->id)) {
            return redirect()->route('member.billing')->with('status', 'Un paiement est déjà en attente. Vérifiez son statut avant de payer à nouveau.');
        }

        try {
            $session = $dodo->createCheckoutSession($plan, $user, $enrollment);
            if (empty($session['session_id']) || empty($session['checkout_url'])) {
                throw new DodoException('Réponse de création de session incomplète.');
            }
        } catch (DodoException) {
            if ($enrollment->wasRecentlyCreated) {
                $enrollments->cancel($enrollment, 'failed');
            }
            Log::warning('Dodo checkout failed', ['user_id' => $user->id, 'plan' => $plan->slug]);

            return back()->withErrors(['dodo' => 'Impossible de démarrer le paiement. Veuillez réessayer.']);
        }

        $enrollment->forceFill(['dodo_checkout_session_id' => $session['session_id']])->save();

        return redirect()->away($session['checkout_url']);
    }

    public function resumePayment(
        Request $request,
        Enrollment $enrollment,
        DodoClient $dodo,
        StripeClient $stripe,
        EnrollmentService $enrollments,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($enrollment->user_id === $user->id
            && in_array($enrollment->payment_provider, ['stripe', 'dodo'], true), 404);

        if ($enrollment->payment_status !== 'pending'
            || ! $enrollment->plan->canBePurchased($user->activeEnrollment())) {
            return redirect()->route('member.billing');
        }

        if ($enrollment->payment_provider === 'dodo') {
            if (! $dodo->isConfigured()) {
                return redirect()->route('member.billing');
            }

            try {
                $session = $dodo->createCheckoutSession($enrollment->plan, $user, $enrollment);
                if (empty($session['session_id']) || empty($session['checkout_url'])) {
                    throw new DodoException('Réponse de création de session incomplète.');
                }
            } catch (DodoException) {
                return back()->withErrors(['dodo' => 'Impossible de reprendre le paiement. Veuillez réessayer.']);
            }

            $enrollment->forceFill(['dodo_checkout_session_id' => $session['session_id']])->save();

            return redirect()->away($session['checkout_url']);
        }

        if (! $enrollment->stripe_checkout_session_id || ! $stripe->isConfigured()) {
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
