@extends('layouts.admin')

@section('content')
    <div class="admin-page-heading">
        <div>
            <h1>Tableau de bord</h1>
            <p>Suivez les clients, les paiements et les tests.</p>
        </div>
        <span class="admin-date"><span class="icon icon-calendar-days" aria-hidden="true"></span>{{ today()->translatedFormat('j F Y') }}</span>
    </div>

    <div class="admin-metrics">
        <a class="admin-metric" href="{{ route('admin.customers') }}">
            <span class="admin-metric-label"><span class="icon icon-users-round" aria-hidden="true"></span>Clients inscrits</span>
            <strong>{{ number_format($stats['customers'], 0, ',', ' ') }}</strong>
        </a>
        <a class="admin-metric" href="{{ route('admin.customers', ['access' => 'active']) }}">
            <span class="admin-metric-label"><span class="icon icon-clipboard-list" aria-hidden="true"></span>Accès actifs</span>
            <strong>{{ number_format($stats['active'], 0, ',', ' ') }}</strong>
        </a>
        <a class="admin-metric" href="{{ route('admin.payments') }}">
            <span class="admin-metric-label"><span class="icon icon-credit-card" aria-hidden="true"></span>Paiements confirmés</span>
            <strong>{{ number_format($stats['paid'], 0, ',', ' ') }}</strong>
        </a>
        <a class="admin-metric" href="{{ route('admin.tests', ['status' => 'submitted']) }}">
            <span class="admin-metric-label"><span class="icon icon-book-open" aria-hidden="true"></span>Tests terminés</span>
            <strong>{{ number_format($stats['attempts'], 0, ',', ' ') }}</strong>
        </a>
    </div>

    <div class="admin-overview">
        <section class="admin-panel" aria-labelledby="admin-activity-title">
            <div class="admin-panel-heading admin-panel-heading-split">
                <h2 id="admin-activity-title"><span class="icon icon-activity" aria-hidden="true"></span>Activité des paiements</h2>
                <span class="admin-period">7 derniers jours</span>
            </div>
            <p>{{ trans_choice('{1} :count paiement enregistré|[0,*] :count paiements enregistrés', $activity->sum('count')) }} · modes réel et test</p>
            <ol class="admin-chart" role="list">
                @foreach ($activity as $day)
                    <li>
                        <strong>{{ $day['count'] }}</strong>
                        <span class="admin-chart-track" aria-hidden="true">
                            <span style="--chart-fill: {{ round($day['count'] * 100 / $chartMax) }}%"></span>
                        </span>
                        <small>{{ $day['label'] }}</small>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="admin-panel" aria-labelledby="admin-actions-title">
            <div class="admin-panel-heading"><h2 id="admin-actions-title">À suivre</h2></div>
            <div class="admin-action-list">
                <a href="{{ route('admin.payments', ['status' => 'pending']) }}">
                    <span class="icon icon-clock" aria-hidden="true"></span>
                    <span><strong>Paiements en attente</strong><small>{{ $stats['pending'] }} à consulter</small></span>
                    <span class="icon icon-arrow-right" aria-hidden="true"></span>
                </a>
                <a id="mopay-settings" href="{{ route('admin.settings') }}#mopay-settings">
                    <span class="icon icon-smartphone-nfc" aria-hidden="true"></span>
                    <span><strong>Réception MoPay</strong><small>{{ $mopayReceiverSet ? 'Numéro enregistré' : 'Numéro à enregistrer' }}</small></span>
                    <span class="icon icon-arrow-right" aria-hidden="true"></span>
                </a>
                <a href="{{ route('admin.tests') }}#catalogue">
                    <span class="icon icon-book-open" aria-hidden="true"></span>
                    <span><strong>Catalogue des tests</strong><small>{{ $stats['tests'] }} séries publiées</small></span>
                    <span class="icon icon-arrow-right" aria-hidden="true"></span>
                </a>
            </div>
        </section>
    </div>

    <section class="admin-panel" aria-labelledby="admin-revenue-title">
        <div class="admin-panel-heading"><h2 id="admin-revenue-title"><span class="icon icon-wallet" aria-hidden="true"></span>Encaissements nets</h2></div>
        @if ($totals->isNotEmpty())
            <dl class="admin-revenue">
                @foreach ($totals as $total)
                    <div>
                        <dt>{{ strtoupper($total->payment_currency) }} · {{ ['live' => 'Réel', 'test' => 'Test'][$total->payment_mode] ?? 'Historique' }}</dt>
                        <dd>{{ \App\Models\Enrollment::formatMoney((int) $total->collected - (int) $total->refunded, $total->payment_currency) }}</dd>
                    </div>
                @endforeach
            </dl>
        @else
            <p>Aucun encaissement confirmé.</p>
        @endif
    </section>

    <section class="admin-panel admin-data-panel" aria-labelledby="admin-payments-title">
        <div class="admin-panel-heading admin-panel-heading-split">
            <h2 id="admin-payments-title">Derniers paiements</h2>
            <a class="text-link" href="{{ route('admin.payments') }}">Voir tous les paiements</a>
        </div>
        @include('admin.payment-table', ['showRefresh' => false])
    </section>

    <section class="admin-panel admin-data-panel" aria-labelledby="admin-tests-title">
        <div class="admin-panel-heading admin-panel-heading-split">
            <h2 id="admin-tests-title">Dernières tentatives</h2>
            <a class="text-link" href="{{ route('admin.tests') }}">Voir toutes les tentatives</a>
        </div>
        @include('admin.attempt-table')
    </section>
@endsection
