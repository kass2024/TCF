@extends('layouts.admin')

@section('content')
    @php
        $mopayOk = $mopayReady && $mopaySettings;
        $mopayLabel = ! $mopayReady ? ($mopayHasCredential ? 'Passerelle HTTPS requise' : 'Clé à configurer') : ($mopaySettings ? 'Passerelle configurée' : 'Numéro de réception requis');
    @endphp
    <div class="adm-page-head">
        <div>
            <h1>Réglages</h1>
            <p>Prestataires de paiement, numéro de réception Mobile Money et compte connecté.</p>
        </div>
    </div>

    <div class="adm-settings">
        <section class="adm-card" id="mopay-settings" aria-labelledby="mopay-title">
            <header class="adm-card-head">
                <div class="adm-card-title-icon">
                    <span class="adm-kpi-icon tone-emerald"><span class="icon icon-smartphone-nfc" aria-hidden="true"></span></span>
                    <div><h2 id="mopay-title">Réception MoPay</h2><p>Les nouveaux paiements MoPay utilisent ce numéro.</p></div>
                </div>
                <span class="adm-pill {{ $mopayOk ? 'pill-success' : 'pill-danger' }}"><span class="adm-dot {{ $mopayOk ? 'is-on' : 'is-off' }}"></span>{{ $mopayLabel }}</span>
            </header>
            <form class="adm-form" method="POST" action="{{ route('admin.payments.mopay.update') }}">
                @csrf
                @method('PATCH')
                <div class="adm-field adm-field-full">
                    <label for="mopay-receiver">Numéro de réception</label>
                    <div class="adm-input-icon">
                        <span class="icon icon-phone" aria-hidden="true"></span>
                        <input id="mopay-receiver" name="mopay_receiver" type="tel" inputmode="tel" value="{{ old('mopay_receiver', $mopaySettings?->mopay_receiver) }}" maxlength="30" placeholder="+250 7XX XXX XXX" required aria-describedby="mopay-help">
                    </div>
                    <p class="adm-help" id="mopay-help">Utilisez un numéro rwandais autorisé par MoPay.</p>
                </div>
                <div class="adm-form-actions"><button class="adm-btn adm-btn-primary" type="submit"><span class="icon icon-save" aria-hidden="true"></span>Enregistrer le numéro</button></div>
            </form>
        </section>

        @if ($dodoEnabled ?? false)
        <section class="adm-card" aria-labelledby="dodo-title">
            <header class="adm-card-head">
                <div class="adm-card-title-icon">
                    <span class="adm-kpi-icon tone-navy"><span class="icon icon-credit-card" aria-hidden="true"></span></span>
                    <div><h2 id="dodo-title">Dodo Payments</h2><p>Paiements par carte</p></div>
                </div>
                <span class="adm-pill {{ $dodoReady ? 'pill-success' : 'pill-danger' }}"><span class="adm-dot {{ $dodoReady ? 'is-on' : 'is-off' }}"></span>{{ $dodoReady ? 'Clé configurée' : 'Clé à configurer' }}</span>
            </header>
            <dl class="adm-dl">
                <div><dt>Mode de paiement</dt><dd><span class="adm-pill {{ $dodoMode === 'live' ? 'pill-success' : ($dodoMode === 'test' ? 'pill-info' : 'pill-danger') }}">{{ ['live' => 'Réel', 'test' => 'Test'][$dodoMode] ?? 'Clé à configurer' }}</span></dd></div>
                <div><dt>Webhook</dt><dd><span class="adm-pill {{ $dodoWebhook ? 'pill-success' : 'pill-danger' }}">{{ $dodoWebhook ? 'Configuré' : 'À configurer' }}</span></dd></div>
            </dl>
            <a class="adm-link" href="{{ route('admin.payments.transactions', ['provider' => 'dodo']) }}">Voir les paiements Dodo Payments <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </section>
        @endif

        <section class="adm-card" aria-labelledby="account-title">
            <header class="adm-card-head">
                <div class="adm-card-title-icon">
                    @if (auth()->user()->avatarUrl())
                        <span class="adm-avatar adm-avatar-lg"><img src="{{ auth()->user()->avatarUrl() }}" alt=""></span>
                    @else
                        <span class="adm-avatar adm-avatar-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    @endif
                    <div><h2 id="account-title">{{ auth()->user()->name }}</h2><p>Administrateur</p></div>
                </div>
            </header>
            <dl class="adm-dl">
                <div><dt>Adresse e-mail</dt><dd>{{ auth()->user()->email }}</dd></div>
                <div><dt>Appareil</dt><dd>{{ auth()->user()->active_device ?: 'Appareil actuel' }}</dd></div>
            </dl>
            <a class="adm-link" href="{{ route('admin.account') }}">Gérer mon profil et mon mot de passe <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </section>
    </div>
@endsection
