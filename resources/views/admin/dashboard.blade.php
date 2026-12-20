@extends('layouts.admin')

@section('content')
    @php
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Bonjour' : ($hour < 18 ? 'Bon après-midi' : 'Bonsoir');
        $weekTotal = $activity->sum('count');
    @endphp

    <div class="adm-hero">
        <div>
            <p class="adm-hero-eyebrow"><span class="icon icon-calendar-days" aria-hidden="true"></span>{{ today()->translatedFormat('l j F Y') }}</p>
            <h1>{{ $greeting }}, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h1>
            <p>Voici l’essentiel de la plateforme aujourd’hui.</p>
        </div>
        <div class="adm-hero-actions">
            <a class="adm-btn adm-btn-light" href="{{ route('admin.tests.new') }}"><span class="icon icon-plus" aria-hidden="true"></span>Nouvelle série</a>
            <a class="adm-btn adm-btn-primary" href="{{ route('admin.payments', ['status' => 'pending']) }}"><span class="icon icon-clock" aria-hidden="true"></span>Paiements en attente</a>
        </div>
    </div>

    <div class="adm-kpis">
        <a class="adm-kpi" href="{{ route('admin.customers') }}" data-reveal>
            <span class="adm-kpi-icon tone-emerald"><span class="icon icon-users-round" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Clients inscrits</span>
            <strong data-count="{{ $stats['customers'] }}">{{ number_format($stats['customers'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot"><span class="adm-trend is-up">+{{ $stats['new_customers'] }}</span> cette semaine</span>
        </a>
        <a class="adm-kpi" href="{{ route('admin.customers', ['access' => 'active']) }}" data-reveal>
            <span class="adm-kpi-icon tone-forest"><span class="icon icon-badge-check" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Accès actifs</span>
            <strong data-count="{{ $stats['active'] }}">{{ number_format($stats['active'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">{{ $stats['customers'] > 0 ? round($stats['active'] * 100 / $stats['customers']) : 0 }} % des clients</span>
        </a>
        <a class="adm-kpi" href="{{ route('admin.payments') }}" data-reveal>
            <span class="adm-kpi-icon tone-navy"><span class="icon icon-credit-card" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Paiements confirmés</span>
            <strong data-count="{{ $stats['paid'] }}">{{ number_format($stats['paid'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">
                @if ($stats['pending'] > 0)
                    <span class="adm-trend is-alert">{{ $stats['pending'] }} en attente</span>
                @else
                    Aucun paiement en attente
                @endif
            </span>
        </a>
        <a class="adm-kpi" href="{{ route('admin.tests', ['status' => 'submitted']) }}" data-reveal>
            <span class="adm-kpi-icon tone-mint"><span class="icon icon-clipboard-check" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Tests terminés</span>
            <strong data-count="{{ $stats['attempts'] }}">{{ number_format($stats['attempts'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">{{ $stats['in_progress'] }} en cours</span>
        </a>
    </div>

    <section class="adm-card adm-analytics-snapshot" aria-labelledby="visitor-snapshot-title" data-reveal>
        <header class="adm-card-head">
            <div>
                <h2 id="visitor-snapshot-title">Visiteurs du site</h2>
                <p>{{ $visitorSummary['live'] }} en ligne maintenant · source principale : {{ $visitorSummary['top_source'] }} · pays principal : {{ $visitorSummary['top_country'] }}</p>
            </div>
            <a class="adm-link" href="{{ route('admin.analytics.index') }}">Ouvrir l’analytique complète <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </header>
        <div class="adm-kpis adm-kpis-compact">
            <div class="adm-kpi"><span class="adm-kpi-icon tone-emerald"><span class="icon icon-users-round" aria-hidden="true"></span></span><span class="adm-kpi-label">Visiteurs aujourd’hui</span><strong>{{ $visitorSummary['today'] }}</strong><span class="adm-kpi-foot">{{ $visitorSummary['pageviews_today'] }} pages vues</span></div>
            <div class="adm-kpi"><span class="adm-kpi-icon tone-forest"><span class="icon icon-activity" aria-hidden="true"></span></span><span class="adm-kpi-label">Visiteurs 7 jours</span><strong>{{ $visitorSummary['week'] }}</strong><span class="adm-kpi-foot">Tous visiteurs, inscrits ou non</span></div>
            <div class="adm-kpi"><span class="adm-kpi-icon tone-navy"><span class="icon icon-monitor-smartphone" aria-hidden="true"></span></span><span class="adm-kpi-label">En ligne</span><strong>{{ $visitorSummary['live'] }}</strong><span class="adm-kpi-foot">Actifs sur les 5 dernières minutes</span></div>
            <div class="adm-kpi"><span class="adm-kpi-icon tone-mint"><span class="icon icon-map-pin" aria-hidden="true"></span></span><span class="adm-kpi-label">Pays principal</span><strong style="font-size:1.15rem">{{ $visitorSummary['top_country'] }}</strong><span class="adm-kpi-foot">{{ $visitorSummary['top_source'] }}</span></div>
        </div>
    </section>

    <div class="adm-grid-main">
        <section class="adm-card" aria-labelledby="activity-title" data-reveal>
            <header class="adm-card-head">
                <div>
                    <h2 id="activity-title">Activité des paiements</h2>
                    <p>{{ trans_choice('{0} Aucun paiement confirmé|{1} :count paiement confirmé|[2,*] :count paiements confirmés', $weekTotal) }} sur 7 jours</p>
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
                            <small>{{ $loop->last ? 'Auj.' : $day['label'] }}</small>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="adm-card" aria-labelledby="todo-title" data-reveal>
            <header class="adm-card-head"><div><h2 id="todo-title">À suivre</h2><p>Actions recommandées</p></div></header>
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
    </div>

    <section class="adm-card" aria-labelledby="revenue-title" data-reveal>
        <header class="adm-card-head"><div><h2 id="revenue-title">Encaissements nets</h2><p>Montants encaissés moins les remboursements, par devise et par mode</p></div></header>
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
    </section>

    <section class="adm-card adm-card-flush" aria-labelledby="payments-title" data-reveal>
        <header class="adm-card-head">
            <div><h2 id="payments-title">Derniers paiements</h2><p>Les 6 transactions les plus récentes</p></div>
            <a class="adm-link" href="{{ route('admin.payments') }}">Tous les paiements <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </header>
        @include('admin.payment-table', ['showRefresh' => false])
    </section>

    <section class="adm-card adm-card-flush" aria-labelledby="attempts-title" data-reveal>
        <header class="adm-card-head">
            <div><h2 id="attempts-title">Dernières tentatives</h2><p>Activité récente des candidats</p></div>
            <a class="adm-link" href="{{ route('admin.tests') }}">Toutes les tentatives <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </header>
        @include('admin.attempt-table')
    </section>
@endsection
