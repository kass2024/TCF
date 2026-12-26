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
                    <a href="{{ route('admin.payments.transactions', ['status' => 'pending']) }}">
                        <span>
                            <strong>{{ $stats['pending'] === 0 ? 'Aucun paiement en attente' : $stats['pending'].' paiement'.($stats['pending'] > 1 ? 's' : '').' en attente' }}</strong>
                            <small>
                                @if ($pendingLatest)
                                    {{ \App\Models\Enrollment::formatMoney($pendingLatest->payment_amount_minor ?? $pendingLatest->amount_cents, $pendingLatest->payment_currency ?? $pendingLatest->currency) }}, depuis le {{ $pendingLatest->created_at?->translatedFormat('j F') }}
                                @else
                                    Tout est à jour
                                @endif
                            </small>
                        </span>
                        <span class="adm-todo-link">Vérifier <span class="icon icon-arrow-right" aria-hidden="true"></span></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.tests', ['status' => 'in_progress']) }}">
                        <span>
                            <strong>{{ $stats['in_progress'] === 0 ? 'Aucun test non terminé' : $stats['in_progress'].' test'.($stats['in_progress'] > 1 ? 's' : '').' non terminé'.($stats['in_progress'] > 1 ? 's' : '') }}</strong>
                            <small>Commencés mais pas encore rendus</small>
                        </span>
                        <span class="adm-todo-link">Voir <span class="icon icon-arrow-right" aria-hidden="true"></span></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.tests', ['view' => 'catalogue']) }}">
                        <span>
                            <strong>Banque de tests</strong>
                            <small>{{ $stats['tests'] }} séries publiées, {{ $stats['drafts'] > 0 ? $stats['drafts'].' brouillon'.($stats['drafts'] > 1 ? 's' : '') : 'aucun brouillon' }}</small>
                        </span>
                        <span class="adm-todo-link">Gérer <span class="icon icon-arrow-right" aria-hidden="true"></span></span>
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
            <div><h2 id="payments-title">Derniers paiements</h2></div>
            <a class="adm-link" href="{{ route('admin.payments.transactions') }}">Tout voir <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </header>
        <div class="adm-table-wrap">
            <table class="adm-table adm-dashboard-table">
                <thead>
                    <tr><th>Client</th><th>Forfait</th><th>Montant</th><th>Mode</th><th>Statut</th><th>Date</th><th>Tests</th></tr>
                </thead>
                <tbody>
                    @php($statusTone = ['paid' => 'pill-success', 'pending' => 'pill-warning', 'failed' => 'pill-danger', 'cancelled' => 'pill-neutral', 'refunded' => 'pill-danger', 'partially_refunded' => 'pill-warning'])
                    @forelse ($payments as $payment)
                        <tr>
                            <td>
                                <strong>{{ $payment->user?->name ?? 'Compte supprimé' }}</strong>
                                <small class="adm-sub">{{ $payment->user?->email }}</small>
                            </td>
                            <td>{{ $payment->plan?->name ?? '—' }}</td>
                            <td><strong class="adm-amount">{{ \App\Models\Enrollment::formatMoney($payment->payment_amount_minor ?? $payment->amount_cents, $payment->payment_currency ?? $payment->currency) }}</strong></td>
                            <td>{{ ['live' => 'Réel', 'test' => 'Test'][$payment->payment_mode] ?? 'Historique' }}</td>
                            <td><span class="adm-pill {{ $statusTone[$payment->payment_status] ?? 'pill-neutral' }}">{{ \App\Models\Enrollment::PAYMENT_STATUSES[$payment->payment_status] ?? 'À vérifier' }}</span></td>
                            <td>
                                <span class="adm-date-cell">{{ $payment->created_at?->translatedFormat('j M Y') }}<small>{{ $payment->created_at?->format('H:i') }}</small></span>
                            </td>
                            <td>{{ $payment->attempts_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="adm-empty"><span class="icon icon-receipt-text" aria-hidden="true"></span><p>Aucun paiement correspondant.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="adm-card adm-card-flush" aria-labelledby="attempts-title" data-reveal>
        <header class="adm-card-head">
            <div><h2 id="attempts-title">Derniers tests passés</h2></div>
            <a class="adm-link" href="{{ route('admin.tests') }}">Tout voir <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </header>
        <div class="adm-table-wrap">
            <table class="adm-table adm-dashboard-table">
                <thead>
                    <tr><th>Candidat</th><th>Test</th><th>Forfait</th><th>Statut</th><th>Résultat</th><th>Début</th></tr>
                </thead>
                <tbody>
                    @forelse ($attempts as $attempt)
                        <tr>
                            <td><strong>{{ $attempt->user?->name ?? 'Compte supprimé' }}</strong></td>
                            <td>
                                @if ($attempt->test)
                                    <strong>{{ $attempt->test->title }}</strong>
                                    <small class="adm-sub">{{ $attempt->test->skillLabel() }}</small>
                                @else
                                    <span class="adm-muted">Série supprimée</span>
                                @endif
                            </td>
                            <td>{{ $attempt->enrollment?->plan?->name ?? '—' }}</td>
                            <td>
                                @if ($attempt->isSubmitted())
                                    <span class="adm-pill pill-success">Terminé</span>
                                @else
                                    <span class="adm-pill pill-neutral">En cours</span>
                                @endif
                            </td>
                            <td>
                                @if ($attempt->isSubmitted() && ! $attempt->isPendingGrading() && $attempt->score !== null && $attempt->total)
                                    {{ $attempt->score }} sur {{ $attempt->total }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="adm-date-cell">{{ $attempt->started_at?->translatedFormat('j M Y') }}<small>{{ $attempt->started_at?->format('H:i') }}</small></span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="adm-empty"><span class="icon icon-clipboard-list" aria-hidden="true"></span><p>Aucune tentative correspondante.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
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
