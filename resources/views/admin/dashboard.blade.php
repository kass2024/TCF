@extends('layouts.admin')

@section('content')
    @php
        $revenue = $totals->count() === 1 ? $totals->first() : null;
        $net = $revenue ? \App\Models\Enrollment::formatMoney((int) $revenue->collected - (int) $revenue->refunded, $revenue->payment_currency) : null;
        $revenueMode = ['live' => 'réel', 'test' => 'test'][$revenue?->payment_mode] ?? null;
    @endphp

    <header class="adm-page-head adm-overview-head">
        <div><h1>Tableau de bord</h1><p>{{ \Illuminate\Support\Str::ucfirst(today()->translatedFormat('l j F Y')) }}</p></div>
        <a class="adm-btn adm-btn-primary" href="{{ route('admin.tests.new') }}">Ajouter un test</a>
    </header>

    <section class="adm-kpis adm-overview-kpis" aria-label="Indicateurs">
        <a class="adm-kpi" href="{{ route('admin.customers') }}">
            <span class="adm-kpi-label">Clients inscrits</span><strong>{{ number_format($stats['customers'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">{{ $stats['new_customers'] }} cette semaine</span>
        </a>
        <a class="adm-kpi" href="{{ route('admin.customers', ['access' => 'active']) }}">
            <span class="adm-kpi-label">Accès actifs</span><strong>{{ number_format($stats['active'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">{{ $stats['customers'] > 0 ? round($stats['active'] * 100 / $stats['customers']) : 0 }} % des clients</span>
        </a>
        <a class="adm-kpi" href="#encaissements">
            <span class="adm-kpi-label">Encaissé</span><strong>{{ $net ?? ($totals->isNotEmpty() ? 'Voir le détail' : '—') }}</strong>
            <span class="adm-kpi-foot">{{ $stats['paid'] }} {{ $stats['paid'] === 1 ? 'paiement' : 'paiements' }}@if ($revenueMode), en mode {{ $revenueMode }}@endif</span>
        </a>
        <a class="adm-kpi" href="{{ route('admin.tests', ['status' => 'submitted']) }}">
            <span class="adm-kpi-label">Tests terminés</span><strong>{{ number_format($stats['attempts'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">{{ $stats['in_progress'] }} en cours</span>
        </a>
        <a class="adm-kpi" href="{{ route('admin.analytics.index') }}" aria-label="Visiteurs du site · Ouvrir l’analytique complète">
            <span class="adm-kpi-label">Visiteurs aujourd’hui</span><strong>{{ number_format($visitorSummary['today'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">{{ $visitorSummary['live'] }} en ligne</span>
        </a>
    </section>

    <div class="adm-grid-main adm-overview-grid">
        <section class="adm-card" aria-labelledby="todo-title" data-reveal>
            <header class="adm-card-head"><div><h2 id="todo-title">À traiter</h2></div></header>
            <ul class="adm-todo">
                <li>
                    <a href="{{ route('admin.payments', ['status' => 'pending']) }}">
                        <span class="adm-todo-icon {{ $stats['pending'] > 0 ? 'tone-red' : 'tone-emerald' }}"><span class="icon icon-clock" aria-hidden="true"></span></span>
                        <span><strong>Paiements en attente</strong><small>{{ $stats['pending'] > 0 ? $stats['pending'].' à vérifier' : 'Tout est à jour' }}</small></span>
                        <span class="icon icon-chevron-right" aria-hidden="true"></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.settings') }}#mopay-settings">
                        <span class="adm-todo-icon {{ $mopayReceiverSet ? 'tone-emerald' : 'tone-red' }}"><span class="icon icon-smartphone-nfc" aria-hidden="true"></span></span>
                        <span><strong>Réception MoPay</strong><small>{{ $mopayReceiverSet ? 'Numéro enregistré' : 'Numéro à enregistrer' }}</small></span>
                        <span class="icon icon-chevron-right" aria-hidden="true"></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.tests', ['view' => 'catalogue']) }}">
                        <span class="adm-todo-icon tone-forest"><span class="icon icon-library" aria-hidden="true"></span></span>
                        <span><strong>Banque de tests</strong><small>{{ $stats['tests'] }} séries publiées · {{ $stats['drafts'] }} brouillon{{ $stats['drafts'] > 1 ? 's' : '' }}</small></span>
                        <span class="icon icon-chevron-right" aria-hidden="true"></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.tests', ['status' => 'in_progress']) }}">
                        <span class="adm-todo-icon tone-navy"><span class="icon icon-activity" aria-hidden="true"></span></span>
                        <span><strong>Tests en cours</strong><small>{{ $stats['in_progress'] }} tentative{{ $stats['in_progress'] > 1 ? 's' : '' }} ouverte{{ $stats['in_progress'] > 1 ? 's' : '' }}</small></span>
                        <span class="icon icon-chevron-right" aria-hidden="true"></span>
                    </a>
                </li>
            </ul>
        </section>
        <section class="adm-card" aria-labelledby="activity-title" data-reveal>
            <header class="adm-card-head">
                <div>
                    <h2 id="activity-title">Paiements confirmés</h2>
                </div>
                <span class="adm-chip">7 derniers jours</span>
            </header>
            <div class="adm-chart" role="img" aria-label="Paiements confirmés par jour sur les 7 derniers jours">
                <div class="adm-chart-grid" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                <ol class="adm-chart-bars">
                    @foreach ($activity as $day)
                        <li class="{{ $loop->last ? 'is-today' : '' }}">
                            <span class="adm-chart-bar" style="--h: {{ max(4, round($day['count'] * 100 / $chartMax)) }}%" data-tip="{{ $day['count'] }} paiement{{ $day['count'] > 1 ? 's' : '' }}">
                                @if ($day['count'] > 0)<b>{{ $day['count'] }}</b>@endif
                            </span>
                            <small>{{ \Illuminate\Support\Str::before($day['label'], '/') }}</small>
                        </li>
                    @endforeach
                </ol>
            </div>
            <p class="adm-chart-month">{{ \Illuminate\Support\Str::ucfirst(today()->translatedFormat('F Y')) }}</p>
        </section>

    </div>

    <section class="adm-card adm-card-flush" aria-labelledby="payments-title" data-reveal>
        <header class="adm-card-head">
            <div><h2 id="payments-title">Derniers paiements</h2><p>Les 6 transactions les plus récentes</p></div>
            <a class="adm-link" href="{{ route('admin.payments') }}">Tout voir <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </header>
        @include('admin.payment-table', ['showRefresh' => false])
    </section>

    <section class="adm-card adm-card-flush" aria-labelledby="attempts-title" data-reveal>
        <header class="adm-card-head">
            <div><h2 id="attempts-title">Derniers tests passés</h2><p>Activité récente des candidats</p></div>
            <a class="adm-link" href="{{ route('admin.tests') }}">Tout voir <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </header>
        @include('admin.attempt-table')
    </section>
    <details class="adm-card adm-revenue-detail" id="encaissements">
        <summary>Encaissements nets par devise et par mode</summary>
        @if ($totals->isNotEmpty())
            <dl class="adm-revenue">
                @foreach ($totals as $total)
                    <div class="{{ $total->payment_mode === 'live' ? 'is-live' : '' }}">
                        <dt>{{ strtoupper($total->payment_currency) }} <span class="adm-pill {{ $total->payment_mode === 'live' ? 'pill-success' : 'pill-neutral' }}">{{ ['live' => 'Réel', 'test' => 'Test'][$total->payment_mode] ?? 'Historique' }}</span></dt>
                        <dd>{{ \App\Models\Enrollment::formatMoney((int) $total->collected - (int) $total->refunded, $total->payment_currency) }}</dd>
                    </div>
                @endforeach
            </dl>
        @else
            <div class="adm-empty"><span class="icon icon-wallet" aria-hidden="true"></span><p>Aucun encaissement confirmé pour l’instant.</p></div>
        @endif
    </details>

@endsection
