<?php

namespace App\Http\Controllers\Admin;

use App\Models\Enrollment;
use App\Models\PaymentSetting;
use App\Models\Plan;
use App\Models\PromoCode;
use App\Services\Payments\DodoClient;
use App\Services\Payments\MopayClient;
use App\Services\Payments\PaymentReconciler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController
{
    public function index(Request $request): View
    {
        $provider = $request->string('provider')->toString();
        $status = $request->string('status')->toString();
        $mode = $request->string('mode')->toString();
        $search = $request->string('q')->trim()->limit(100, '')->toString();
        $payments = Enrollment::whereNotNull('payment_provider')
            ->with(['user', 'plan'])->withCount('attempts')->latest()
            ->when(in_array($provider, ['dodo', 'stripe', 'mopay', 'promo'], true), fn ($query) => $query->where('payment_provider', $provider))
            ->when(array_key_exists($status, Enrollment::PAYMENT_STATUSES), fn ($query) => $query->where('payment_status', $status))
            ->when(in_array($mode, ['test', 'live'], true), fn ($query) => $query->where('payment_mode', $mode))
            ->when($search !== '', fn ($query) => $query->where(function ($matches) use ($search): void {
                $search = '%'.$search.'%';
                $matches->where('provider_reference', 'like', $search)
                    ->orWhere('dodo_checkout_session_id', 'like', $search)
                    ->orWhere('stripe_checkout_session_id', 'like', $search)
                    ->orWhere('stripe_payment_intent_id', 'like', $search)
                    ->orWhereHas('user', fn ($user) => $user->where('email', 'like', $search)->orWhere('name', 'like', $search));
            }));

        return view('admin.payments', [
            'title' => 'Paiements',
            'payments' => $payments->paginate(25)->withQueryString(),
            'provider' => $provider,
            'status' => $status,
            'mode' => $mode,
            'search' => $search,
            'plans' => Plan::active()->orderBy('sort')->orderBy('id')->get(),
            'promoCodes' => PromoCode::with(['plan', 'usedBy', 'creator'])->latest('id')->limit(30)->get(),
        ]);
    }

    public function settings(DodoClient $dodo, MopayClient $mopay): View
    {
        return view('admin.settings', [
            'title' => 'Réglages',
            'dodoEnabled' => (bool) config('services.dodo.enabled', false),
            'dodoMode' => $dodo->paymentMode(),
            'dodoWebhook' => $dodo->webhookConfigured(),
            'dodoReady' => $dodo->isConfigured(),
            'mopayReady' => $mopay->configured(),
            'mopaySettings' => PaymentSetting::find(PaymentSetting::CURRENT),
            'mopayHasCredential' => $mopay->hasCredential(),
        ]);
    }

    public function updateMopayReceiver(Request $request): RedirectResponse
    {
        $data = $request->validate(['mopay_receiver' => ['required', 'string', 'max:30']]);
        $receiver = MopayClient::normalizeMsisdn($data['mopay_receiver']);
        if ($receiver === null) {
            throw ValidationException::withMessages(['mopay_receiver' => 'Saisissez un numéro Mobile Money du Rwanda valide.']);
        }

        PaymentSetting::updateOrCreate(
            ['id' => PaymentSetting::CURRENT],
            ['mopay_receiver' => $receiver, 'updated_by' => $request->user()->id],
        );

        return redirect(route('admin.settings').'#mopay-settings')->with('status', 'Numéro de réception MoPay enregistré.');
    }

    public function refresh(Enrollment $enrollment, PaymentReconciler $payments): RedirectResponse
    {
        abort_unless($enrollment->payment_provider !== null, 404);
        $payment = $payments->refresh($enrollment);
        $label = Enrollment::PAYMENT_STATUSES[$payment->payment_status] ?? 'À vérifier';

        return back()->with('status', 'Statut du paiement : '.$label.'.');
    }
}
