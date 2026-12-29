<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\PaymentLink;
use App\Services\Analytics\VisitorGeoService;
use App\Services\EnrollmentService;
use App\Services\Payments\CheckoutQuote;
use App\Services\Payments\DodoClient;
use App\Services\Payments\LocalCurrencyQuote;
use App\Services\Payments\DodoException;
use App\Services\Payments\PaymentReconciler;
use App\Support\CheckoutPaymentMethods;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class GiftPaymentController
{
    public function show(
        Request $request,
        string $token,
        DodoClient $dodo,
        VisitorGeoService $geo,
        CheckoutQuote $quotes,
        LocalCurrencyQuote $localCurrency,
    ): View {
        $link = $this->findLink($token);
        $beneficiary = $link->user;
        $plan = $link->plan;
        $current = $beneficiary->activeEnrollment();
        $dodoEnabled = (bool) config('services.dodo.enabled', false);
        $dodoAvailable = $dodoEnabled && $dodo->isConfigured() && $dodo->productIdFor($plan) !== null;
        $geoInfo = $geo->locate($request->ip());
        $paymentRegions = CheckoutPaymentMethods::forGeo($geoInfo);
        $methodQuotes = $dodoAvailable
            ? $quotes->forMethods($plan, [...$paymentRegions['primary'], ...$paymentRegions['others']])
            : [];

        $reason = null;
        if (! $link->isValid()) {
            $reason = 'Ce lien de paiement a expiré. Demandez un nouveau lien au titulaire du compte.';
        } elseif (! $plan->active) {
            $reason = 'Ce forfait n’est plus disponible.';
        } elseif ($beneficiary->isAdmin() || ! $plan->canBePurchased($current)) {
            $reason = 'Ce forfait est déjà actif ou ne peut plus être acheté pour ce compte.';
        } elseif (! $dodoAvailable) {
            $reason = 'Le paiement en ligne est temporairement indisponible.';
        }

        return view('gift-checkout', [
            'title' => 'Payer pour '.$beneficiary->name,
            'link' => $link,
            'beneficiary' => $beneficiary,
            'plan' => $plan,
            'reason' => $reason,
            'available' => $reason === null,
            'paymentRegions' => $paymentRegions,
            'methodQuotes' => $methodQuotes,
            'localQuote' => $localCurrency->forPlan($plan, $geoInfo['country_code'] ?? null),
        ]);
    }

    public function store(
        Request $request,
        string $token,
        DodoClient $dodo,
        EnrollmentService $enrollments,
    ): RedirectResponse {
        $link = $this->findLink($token);
        if (! $link->isValid()) {
            return redirect()->route('payment.link.show', ['token' => $link->token]);
        }

        $beneficiary = $link->user;
        $plan = $link->plan;
        abort_unless($plan->active, 404);

        if ($beneficiary->isAdmin() || ! $plan->canBePurchased($beneficiary->activeEnrollment())) {
            return redirect()->route('payment.link.show', ['token' => $link->token]);
        }

        if (! (bool) config('services.dodo.enabled', false) || ! $dodo->isConfigured() || $dodo->productIdFor($plan) === null) {
            return back()->withErrors(['payment' => 'Le paiement en ligne est temporairement indisponible.']);
        }

        $preferredMethod = (string) $request->input('payment_method', '');
        if (! in_array($preferredMethod, DodoClient::PAYMENT_METHOD_TYPES, true)) {
            $preferredMethod = '';
        }
        if ($preferredMethod === 'apple_pay' && ! $this->applePayLikelyAvailable($request)) {
            return back()->withErrors([
                'payment' => 'Apple Pay s’ouvre sur un iPhone, un iPad ou un Mac avec Safari. Choisissez un autre moyen de paiement.',
            ]);
        }

        $enrollment = $enrollments->reserveCheckout($beneficiary, $plan, 'dodo', ['payment_mode' => $dodo->paymentMode()]);
        if ($enrollment === null) {
            return redirect()->route('payment.link.show', ['token' => $link->token]);
        }

        if (! $enrollment->wasRecentlyCreated
            && ($enrollment->payment_provider !== 'dodo' || $enrollment->plan_id !== $plan->id)) {
            return redirect()->route('payment.link.show', ['token' => $link->token])
                ->withErrors(['payment' => 'Un paiement est déjà en attente pour ce compte.']);
        }

        try {
            $session = $dodo->createCheckoutSession(
                $plan,
                $beneficiary,
                $enrollment,
                $preferredMethod !== '' ? $preferredMethod : null,
                route('payment.link.success', ['token' => $link->token, 'enrollment' => $enrollment->id]),
                route('payment.link.cancel', ['token' => $link->token]),
            );
            if (empty($session['session_id']) || empty($session['checkout_url'])) {
                throw new DodoException('Réponse de création de session incomplète.');
            }
        } catch (DodoException) {
            if ($enrollment->wasRecentlyCreated) {
                $enrollments->cancel($enrollment, 'failed');
            }
            Log::warning('Gift Dodo checkout failed', ['link_id' => $link->id, 'plan' => $plan->slug]);

            return back()->withErrors(['payment' => 'Impossible de démarrer le paiement. Veuillez réessayer.']);
        }

        $enrollment->forceFill(['dodo_checkout_session_id' => $session['session_id']])->save();

        return redirect()->away($session['checkout_url']);
    }

    public function success(
        Request $request,
        string $token,
        DodoClient $dodo,
        EnrollmentService $enrollments,
        PaymentReconciler $payments,
    ): View {
        $link = $this->findLink($token);
        $userId = $link->user_id;
        $enrollment = null;
        $dodoPaymentId = $request->string('payment_id')->toString();

        if ($dodoPaymentId !== '') {
            $enrollment = Enrollment::with('plan')
                ->where('user_id', $userId)
                ->where(fn ($query) => $query
                    ->where('provider_reference', $dodoPaymentId)
                    ->orWhere('dodo_checkout_session_id', $dodoPaymentId))
                ->first();

            if ($dodo->isConfigured() && ($enrollment === null || $enrollment->payment_provider === 'dodo')) {
                try {
                    $remote = $dodo->retrievePayment($dodoPaymentId);
                    $activated = $enrollments->activateFromDodoPayment($remote);
                    if ($activated !== null && (int) $activated->user_id === (int) $userId) {
                        $enrollment = $activated->load('plan');
                    }
                    if ($enrollment === null) {
                        $enrollment = $this->enrollmentFromPayment($remote, $userId);
                    }
                } catch (DodoException) {
                    // The webhook will finish confirmation when Dodo is unreachable.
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

        return view('gift-payment-success', [
            'title' => 'Confirmation du paiement',
            'link' => $link,
            'enrollment' => $enrollment?->load('plan'),
        ]);
    }

    public function cancel(string $token): RedirectResponse
    {
        $link = $this->findLink($token);

        return redirect()->route('payment.link.show', ['token' => $link->token])
            ->with('status', 'Paiement interrompu. Vous pouvez réessayer quand vous le souhaitez.');
    }

    private function applePayLikelyAvailable(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return preg_match('/iPhone|iPad|Macintosh|Mac OS X/i', $agent) === 1
            && preg_match('/Safari/i', $agent) === 1
            && preg_match('/Chrome|CriOS|FxiOS|EdgiOS|OPiOS|Edg\//i', $agent) !== 1;
    }

    private function findLink(string $token): PaymentLink
    {
        return PaymentLink::with(['user', 'plan'])->where('token', $token)->firstOrFail();
    }

    private function enrollmentFromPayment(array $payment, int $userId): ?Enrollment
    {
        $sessionId = $payment['checkout_session_id'] ?? null;
        if (is_string($sessionId) && $sessionId !== '') {
            $found = Enrollment::with('plan')
                ->where('user_id', $userId)
                ->where('payment_provider', 'dodo')
                ->where('dodo_checkout_session_id', $sessionId)
                ->first();
            if ($found !== null) {
                return $found;
            }
        }

        $metadata = is_array($payment['metadata'] ?? null) ? $payment['metadata'] : [];
        if (isset($metadata['enrollment_id']) && ctype_digit((string) $metadata['enrollment_id'])
            && (! isset($metadata['user_id']) || (string) $metadata['user_id'] === (string) $userId)) {
            return Enrollment::with('plan')
                ->where('user_id', $userId)
                ->whereKey((int) $metadata['enrollment_id'])
                ->first();
        }

        return null;
    }
}
