<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\PaymentLink;
use App\Models\PaymentSetting;
use App\Services\Analytics\VisitorGeoService;
use App\Models\Plan;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\Payments\CheckoutQuote;
use App\Services\Payments\DodoClient;
use App\Services\Payments\DodoException;
use App\Services\Payments\LocalCurrencyQuote;
use App\Services\Payments\MopayClient;
use App\Services\Payments\RwandanFrancQuote;
use App\Services\Stripe\StripeClient;
use App\Services\Stripe\StripeException;
use App\Support\CheckoutPaymentMethods;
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
        StripeClient $stripe,
        VisitorGeoService $geo,
        CheckoutQuote $quotes,
        LocalCurrencyQuote $localCurrency,
    ): View|RedirectResponse {
        abort_unless($plan->active, 404);

        $member = $request->user();
        $currentEnrollment = $member?->activeEnrollment();
        if ($member?->isAdmin() || ! $plan->canBePurchased($currentEnrollment)) {
            return redirect()->route('dashboard');
        }

        $geoInfo = $geo->locate($request->ip());
        $mopayRegionAllowed = $geo->isInRwanda($request->ip());
        $mopayAvailable = $mopayRegionAllowed && $mopay->configured() && PaymentSetting::mopayReceiver() !== null;
        $dodoEnabled = (bool) config('services.dodo.enabled', false);
        $dodoAvailable = $dodoEnabled && $dodo->isConfigured() && $dodo->productIdFor($plan) !== null;
        $stripeAvailable = $stripe->isConfigured();
        $paymentRegions = CheckoutPaymentMethods::forGeo($geoInfo);
        $methodQuotes = $dodoAvailable
            ? $quotes->forMethods($plan, [...$paymentRegions['primary'], ...$paymentRegions['others']])
            : [];

        return view('checkout', [
            'title' => 'Forfait '.$plan->name,
            'plan' => $plan,
            'currentEnrollment' => $currentEnrollment,
            'enrollment' => $currentEnrollment,
            'memberLayout' => $member !== null && ! $member->isAdmin(),
            'mopayVisible' => $mopayRegionAllowed,
            'mopayAvailable' => $mopayAvailable,
            'mopayQuote' => $mopayAvailable && $member !== null ? $quote->amountFor($plan) : null,
            'dodoEnabled' => $dodoEnabled,
            'dodoAvailable' => $dodoAvailable,
            'stripeAvailable' => $stripeAvailable,
            'paymentRegions' => $paymentRegions,
            'methodQuotes' => $methodQuotes,
            'localQuote' => $localCurrency->forPlan($plan, $geoInfo['country_code'] ?? null),
            'paymentLink' => $member !== null ? PaymentLink::issue($member, $plan) : null,
        ]);
    }

    public function store(
        Request $request,
        Plan $plan,
        DodoClient $dodo,
        StripeClient $stripe,
        EnrollmentService $enrollments,
    ): RedirectResponse {
        abort_unless($plan->active, 404);

        $user = $request->user();
        if ($user->isAdmin() || ! $plan->canBePurchased($user->activeEnrollment())) {
            return redirect()->route('dashboard');
        }

        if ((bool) config('services.dodo.enabled', false)) {
            $preferredMethod = (string) $request->input('payment_method', '');
            if (! in_array($preferredMethod, DodoClient::PAYMENT_METHOD_TYPES, true)) {
                $preferredMethod = '';
            }
            if ($preferredMethod === 'apple_pay' && ! $this->applePayLikelyAvailable($request)) {
                return back()->withErrors([
                    'dodo' => 'Apple Pay s’ouvre sur un iPhone, un iPad ou un Mac avec Safari. Choisissez un autre moyen de paiement.',
                ]);
            }

            return $this->storeWithDodo($plan, $user, $dodo, $enrollments, $preferredMethod !== '' ? $preferredMethod : null);
        }

        if (! $stripe->isConfigured()) {
            return back()->withErrors([
                'stripe' => 'Le paiement en ligne n’est pas encore activé. Ajoutez vos clés Stripe.',
            ]);
        }

        $enrollment = $enrollments->reserveCheckout($user, $plan, 'stripe', ['payment_mode' => $stripe->paymentMode()]);
        if ($enrollment === null) {
            return redirect()->route('dashboard');
        }
        if (! $enrollment->wasRecentlyCreated && $enrollment->payment_provider !== 'stripe') {
            $enrollments->cancel($enrollment, 'cancelled');
            $enrollment = $enrollments->reserveCheckout($user, $plan, 'stripe', ['payment_mode' => $stripe->paymentMode()]);
            if ($enrollment === null) {
                return redirect()->route('dashboard');
            }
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
            if ($enrollment->wasRecentlyCreated) {
                $enrollments->cancel($enrollment, 'failed');
            }
            Log::warning('Stripe checkout failed', ['user_id' => $user->id, 'plan' => $plan->slug]);

            return back()->withErrors(['stripe' => 'Impossible de démarrer le paiement Stripe. Veuillez réessayer.']);
        }

        $enrollment->forceFill(['stripe_checkout_session_id' => $session['id']])->save();

        return redirect()->away($session['url']);
    }

    private function storeWithDodo(Plan $plan, User $user, DodoClient $dodo, EnrollmentService $enrollments, ?string $preferredMethod = null): RedirectResponse
    {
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
            $session = $dodo->createCheckoutSession($plan, $user, $enrollment, $preferredMethod);
            if (empty($session['session_id']) || empty($session['checkout_url'])) {
                throw new DodoException('Réponse de création de session incomplète.');
            }
        } catch (DodoException) {
            if ($enrollment->wasRecentlyCreated) {
                $enrollments->cancel($enrollment, 'failed');
            }
            Log::warning('Dodo checkout failed', ['user_id' => $user->id, 'plan' => $plan->slug, 'method' => $preferredMethod]);

            return back()->withErrors(['dodo' => 'Ce moyen de paiement n’a pas pu ouvrir la page sécurisée. Choisissez un autre moyen, ou réessayez.']);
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
            if (! (bool) config('services.dodo.enabled', false) || ! $dodo->isConfigured()) {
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

    private function applePayLikelyAvailable(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return preg_match('/iPhone|iPad|Macintosh|Mac OS X/i', $agent) === 1
            && preg_match('/Safari/i', $agent) === 1
            && preg_match('/Chrome|CriOS|FxiOS|EdgiOS|OPiOS|Edg\//i', $agent) !== 1;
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
