@extends('layouts.admin')

@section('content')
    <div class="admin-page-heading">
        <div>
            <h1>Réglages</h1>
            <p>Consultez les prestataires de paiement et gérez le numéro de réception Mobile Money.</p>
        </div>
    </div>

    <div class="admin-settings-grid">
        <section class="admin-panel" id="mopay-settings" aria-labelledby="mopay-settings-title">
            <div class="admin-panel-heading">
                <h2 id="mopay-settings-title"><span class="icon icon-smartphone-nfc" aria-hidden="true"></span>Réception MoPay</h2>
            </div>
            <p>Les nouveaux paiements MoPay utilisent le numéro Mobile Money enregistré ici.</p>
            <p class="admin-provider-status">
                <span class="badge {{ $mopayReady && $mopaySettings ? 'badge-success' : 'badge-warning' }}">
                    {{ ! $mopayReady ? ($mopayHasCredential ? 'Passerelle HTTPS requise' : 'Clé à configurer') : ($mopaySettings ? 'Passerelle configurée' : 'Numéro de réception requis') }}
                </span>
            </p>
            <form class="admin-settings-form" method="POST" action="{{ route('admin.payments.mopay.update') }}">
                @csrf
                @method('PATCH')
                <div class="field">
                    <label for="mopay-receiver">Numéro de réception MoPay</label>
                    <input id="mopay-receiver" name="mopay_receiver" type="tel" inputmode="tel" value="{{ old('mopay_receiver', $mopaySettings?->mopay_receiver) }}" maxlength="30" placeholder="+250 7XX XXX XXX" required aria-describedby="mopay-help">
                    <p class="field-help" id="mopay-help">Utilisez un numéro rwandais autorisé par MoPay.</p>
                </div>
                <button class="button" type="submit">Enregistrer le numéro</button>
            </form>
        </section>

        <section class="admin-panel" aria-labelledby="stripe-settings-title">
            <div class="admin-panel-heading">
                <h2 id="stripe-settings-title"><span class="icon icon-credit-card" aria-hidden="true"></span>Stripe</h2>
            </div>
            <dl class="admin-settings-dl">
                <div><dt>Mode de paiement</dt><dd>{{ ['live' => 'Réel', 'test' => 'Test'][$stripeMode] ?? 'Clé à configurer' }}</dd></div>
                <div><dt>Webhook</dt><dd>{{ $stripeWebhook ? 'Configuré' : 'À configurer' }}</dd></div>
            </dl>
            <a class="text-link" href="{{ route('admin.payments', ['provider' => 'stripe']) }}">Voir les paiements Stripe <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </section>

        <section class="admin-panel" aria-labelledby="admin-account-title">
            <div class="admin-panel-heading">
                <h2 id="admin-account-title"><span class="icon icon-lock-keyhole" aria-hidden="true"></span>Compte connecté</h2>
            </div>
            <dl class="admin-settings-dl">
                <div><dt>Administrateur</dt><dd>{{ auth()->user()->name }}</dd></div>
                <div><dt>Adresse e-mail</dt><dd>{{ auth()->user()->email }}</dd></div>
                <div><dt>Appareil</dt><dd>{{ auth()->user()->active_device ?: 'Appareil actuel' }}</dd></div>
            </dl>
        </section>
    </div>
@endsection
