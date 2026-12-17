@extends('layouts.site')

@section('content')
    <section class="section admin-section">
        <div class="container">
            @include('admin.nav')
            <div class="section-heading dash-heading">
                <h1>Tableau de bord</h1>
                <p>Suivez les paiements, les accès aux forfaits et les résultats des tests.</p>
            </div>

            <div class="stat-grid">
                <div class="stat-card"><span>Paiements confirmés</span><strong>{{ $stats['paid'] }}</strong></div>
                <div class="stat-card"><span>Paiements en attente</span><strong>{{ $stats['pending'] }}</strong></div>
                <div class="stat-card"><span>Accès actifs</span><strong>{{ $stats['active'] }}</strong></div>
                <div class="stat-card"><span>Tests terminés</span><strong>{{ $stats['attempts'] }}</strong></div>
                <div class="stat-card"><span>Tests publiés</span><strong>{{ $stats['tests'] }}</strong></div>
                <div class="stat-card"><span>Comptes</span><strong>{{ $stats['users'] }}</strong></div>
            </div>

            <div class="admin-overview-grid section-action">
                <section class="info-card">
                    <h2>Encaissements nets</h2>
                    @forelse ($totals as $total)
                        <dl class="admin-total">
                            <dt>{{ strtoupper($total->payment_currency) }} · {{ ['live' => 'Réel', 'test' => 'Test'][$total->payment_mode] ?? 'Historique' }}</dt>
                            <dd>{{ \App\Models\Enrollment::formatMoney((int) $total->collected - (int) $total->refunded, $total->payment_currency) }}</dd>
                        </dl>
                    @empty
                        <p>Aucun encaissement confirmé.</p>
                    @endforelse
                </section>
                <section class="info-card">
                    <h2>Prestataires</h2>
                    <dl>
                        <dt>Stripe</dt>
                        <dd>{{ ['live' => 'Mode réel', 'test' => 'Mode test'][$stripeMode] ?? 'Clé à configurer' }} · {{ $stripeWebhook ? 'Webhook configuré' : 'Vérification au retour ou depuis les paiements' }}</dd>
                        <dt>MoPay</dt>
                        <dd>{{ ! $mopayReady ? ($mopayHasCredential ? 'Passerelle HTTPS requise' : 'Clé à configurer') : ($mopaySettings ? 'Disponible · conversion CAD vers RWF' : 'Numéro de réception requis') }}</dd>
                    </dl>
                </section>
            </div>

            <section class="info-card section-action" id="mopay-settings">
                <h2>Réception MoPay</h2>
                <p>Les nouveaux paiements MoPay sont versés au portefeuille Mobile Money enregistré ici.</p>
                <form class="admin-filters section-action" method="POST" action="{{ route('admin.payments.mopay.update') }}">
                    @csrf
                    @method('PATCH')
                    <div class="field">
                        <label for="mopay-receiver">Numéro de réception MoPay</label>
                        <input id="mopay-receiver" name="mopay_receiver" type="tel" inputmode="tel" value="{{ old('mopay_receiver', $mopaySettings?->mopay_receiver) }}" maxlength="30" placeholder="+250 7XX XXX XXX" required>
                        @error('mopay_receiver')<p class="field-help" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <button class="button" type="submit">Enregistrer le numéro</button>
                </form>
            </section>

            <div class="section-heading dash-heading admin-heading">
                <h2>Derniers paiements</h2>
                <a class="text-link" href="{{ route('admin.payments') }}">Voir tous les paiements</a>
            </div>
            @include('admin.payment-table', ['showRefresh' => false])

            <div class="section-heading dash-heading admin-heading">
                <h2>Activité récente des tests</h2>
                <a class="text-link" href="{{ route('admin.tests') }}">Voir toutes les tentatives</a>
            </div>
            @include('admin.attempt-table')
        </div>
    </section>
@endsection
