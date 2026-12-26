@extends('layouts.admin')

@section('content')
    @php
        $money = fn (?int $amount, ?string $code = null) => \App\Models\Enrollment::formatMoney((int) ($amount ?? 0), $code ?? $currency);
        $statusTone = ['paid' => 'pill-success', 'pending' => 'pill-warning', 'failed' => 'pill-danger', 'cancelled' => 'pill-neutral', 'refunded' => 'pill-danger', 'partially_refunded' => 'pill-warning'];
    @endphp

    <div class="adm-page-head adm-pay-head">
        <div>
            <h1>Paiements</h1>
            <p>Suivez les encaissements, les remboursements et la performance de vos ventes.</p>
        </div>
        <div class="adm-pay-controls">
            @if ($metrics['pending'] > 0)
                <a class="adm-pay-alert" href="{{ route('admin.payments.transactions', ['status' => 'pending']) }}">
                    <span class="icon icon-clock" aria-hidden="true"></span>{{ $metrics['pending'] }} en attente
                </a>
            @endif
            @if ($currencies->count() > 1)
                <form method="GET" action="{{ route('admin.payments') }}" class="adm-pay-currency-form">
                    <input type="hidden" name="period" value="{{ $period }}">
                    <div class="adm-select">
                        <select name="currency" aria-label="Devise" onchange="this.form.submit()">
                            @foreach ($currencies as $code)
                                <option value="{{ $code }}" @selected($currency === $code)>{{ strtoupper($code) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <noscript><button class="adm-btn adm-btn-sm adm-btn-outline" type="submit">OK</button></noscript>
                </form>
            @endif
            <div class="adm-segment" role="group" aria-label="Période">
                @foreach ($periods as $value => $label)
                    <a class="adm-btn adm-btn-sm {{ $period === $value ? 'adm-btn-primary' : 'adm-btn-outline' }}" href="{{ route('admin.payments', ['period' => $value, 'currency' => $currency]) }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </div>

    @include('admin.partials.payment-tabs', ['activeTab' => 'overview'])

    <section class="adm-kpis adm-pay-kpis" aria-label="Indicateurs de paiement">
        <div class="adm-kpi">
            <div class="adm-kpi-top">
                <span class="adm-kpi-icon tone-emerald"><span class="icon icon-wallet" aria-hidden="true"></span></span>
                @if ($netChange !== null)
                    <span class="adm-trend {{ $netChange >= 0 ? 'is-up' : 'is-alert' }}">{{ $netChange >= 0 ? '+' : '' }}{{ number_format($netChange, 1, ',', ' ') }} %</span>
                @elseif ($netIsNew)
                    <span class="adm-trend is-up">Nouveau</span>
                @endif
            </div>
            <span class="adm-kpi-label">Revenu net</span>
            @if ($currencyTotals->count() > 1)
                <div class="adm-pay-kpi-currencies">
                    @foreach ($currencyTotals as $total)
                        <div class="adm-pay-kpi-currency {{ $total['code'] === $currency ? 'is-active' : '' }}">
                            <strong>{{ $money($total['net'], $total['code']) }}</strong>
                            <span>{{ strtoupper($total['code']) }} · {{ $total['successful'] }} paiement{{ $total['successful'] > 1 ? 's' : '' }}</span>
                            <small>Brut {{ $money($total['gross'], $total['code']) }} · Remb. {{ $money($total['refunded'], $total['code']) }}</small>
                        </div>
                    @endforeach
                </div>
                <span class="adm-kpi-foot">Total période · {{ $currencyTotals->count() }} devises</span>
            @else
                <strong>{{ $money($metrics['net']) }}</strong>
                <span class="adm-kpi-foot">Brut {{ $money($metrics['gross']) }} · Remb. {{ $money($metrics['refunded']) }}</span>
            @endif
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-top">
                <span class="adm-kpi-icon tone-forest"><span class="icon icon-receipt-text" aria-hidden="true"></span></span>
            </div>
            <span class="adm-kpi-label">Paiements réussis</span>
            <strong>{{ number_format($metrics['successful'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">{{ number_format($metrics['total'], 0, ',', ' ') }} transaction{{ $metrics['total'] > 1 ? 's' : '' }} · {{ $metrics['pending'] }} en attente</span>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-top">
                <span class="adm-kpi-icon tone-navy"><span class="icon icon-credit-card" aria-hidden="true"></span></span>
            </div>
            <span class="adm-kpi-label">Panier moyen</span>
            <strong>{{ $money($metrics['aov']) }}</strong>
            <span class="adm-kpi-foot">{{ $metrics['payers'] }} client{{ $metrics['payers'] > 1 ? 's' : '' }} payant{{ $metrics['payers'] > 1 ? 's' : '' }} · max. {{ $metrics['max_paid'] > 0 ? $money($metrics['max_paid']) : '—' }}</span>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-top">
                <span class="adm-kpi-icon tone-mint"><span class="icon icon-trending-up" aria-hidden="true"></span></span>
            </div>
            <span class="adm-kpi-label">Taux de réussite</span>
            <strong>{{ number_format($metrics['success_rate'], 1, ',', ' ') }} %</strong>
            <span class="adm-kpi-foot">{{ $metrics['refunded_count'] }} remboursé{{ $metrics['refunded_count'] > 1 ? 's' : '' }} · {{ number_format($metrics['refund_rate'], 1, ',', ' ') }} % du brut</span>
        </div>
    </section>

    <div class="adm-pay-grid-main">
        <section class="adm-card adm-pay-chart-card" aria-labelledby="pay-trend-title">
            <header class="adm-card-head">
                <div>
                    <h2 id="pay-trend-title">Évolution des encaissements</h2>
                    <p>Revenu net quotidien · {{ $periodLabel }} · {{ strtoupper($currency) }}</p>
                </div>
                <span class="adm-chip"><span class="icon icon-calendar-days" aria-hidden="true"></span>{{ $periodLabel }}</span>
            </header>
            <div class="adm-pay-chart-wrap">
                <svg class="adm-pay-chart-svg" viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}" role="img" aria-label="Revenu net par jour sur {{ $periodLabel }}">
                    <defs>
                        <linearGradient id="admPayArea" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#10b981" stop-opacity=".28" />
                            <stop offset="100%" stop-color="#10b981" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    @foreach ($chart['grid'] as $line)
                        <line x1="58" x2="{{ $chart['width'] - 14 }}" y1="{{ $line['y'] }}" y2="{{ $line['y'] }}" class="adm-pay-grid-line" />
                        <text x="48" y="{{ $line['y'] + 4 }}" text-anchor="end" class="adm-pay-axis-y">{{ $line['label'] }}</text>
                    @endforeach
                    <path d="{{ $chart['area'] }}" fill="url(#admPayArea)" />
                    <path d="{{ $chart['line'] }}" class="adm-pay-line" />
                    @foreach ($chart['points'] as $point)
                        <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="{{ $point['value'] > 0 ? 3.4 : 2 }}" class="adm-pay-dot {{ $point['value'] > 0 ? '' : 'is-zero' }}">
                            <title>{{ $point['tooltip'] }}</title>
                        </circle>
                    @endforeach
                    @foreach ($chart['x_labels'] as $label)
                        <text x="{{ $label['x'] }}" y="{{ $chart['height'] - 10 }}" text-anchor="middle" class="adm-pay-axis-x">{{ $label['label'] }}</text>
                    @endforeach
                </svg>
            </div>
            <dl class="adm-pay-chart-stats">
                <div><dt>Total période</dt><dd>{{ $money($trend['total']) }}</dd></div>
                <div><dt>Moyenne / jour</dt><dd>{{ $money($trend['average']) }}</dd></div>
                <div><dt>Meilleur jour</dt><dd>@if ($trend['best']){{ $money($trend['best']['value']) }} <small>{{ $trend['best']['label'] }}</small>@else — @endif</dd></div>
                <div><dt>Panier maximal</dt><dd>{{ $metrics['max_paid'] > 0 ? $money($metrics['max_paid']) : '—' }}</dd></div>
            </dl>
        </section>

        <section class="adm-card" aria-labelledby="pay-provider-title">
            <header class="adm-card-head">
                <div>
                    <h2 id="pay-provider-title">Prestataires</h2>
                    <p>Répartition des encaissements · {{ strtoupper($currency) }}</p>
                </div>
            </header>
            @if ($providers->isEmpty())
                <div class="adm-empty"><span class="icon icon-credit-card" aria-hidden="true"></span><p>Aucun paiement sur la période.</p></div>
            @else
                <div class="adm-pay-donut-wrap">
                    <div class="adm-pay-donut-box">
                        <svg class="adm-pay-donut" viewBox="0 0 160 160" role="img" aria-label="Répartition par prestataire">
                            <circle cx="80" cy="80" r="62" fill="none" stroke="#eef2f6" stroke-width="18" />
                            @foreach ($providerSegments as $segment)
                                <circle cx="80" cy="80" r="62" fill="none" stroke="{{ $segment['color'] }}" stroke-width="18" stroke-dasharray="{{ $segment['dash'] }} {{ $segment['gap'] }}" stroke-dashoffset="{{ $segment['offset'] }}" transform="rotate(-90 80 80)">
                                    <title>{{ $segment['label'] }} · {{ number_format($segment['percent'], 1, ',', ' ') }} %</title>
                                </circle>
                            @endforeach
                        </svg>
                        <div class="adm-pay-donut-center">
                            <strong>{{ $providerTotalNet > 0 ? $money($providerTotalNet) : number_format($providerCount, 0, ',', ' ') }}</strong>
                            <span>{{ $providerTotalNet > 0 ? 'Net' : 'paiement'.($providerCount > 1 ? 's' : '') }}</span>
                        </div>
                    </div>
                    <ul class="adm-pay-legend">
                        @foreach ($providers as $provider)
                            <li>
                                <span class="adm-pay-legend-dot" style="--c: {{ $provider['color'] }}"></span>
                                <span class="adm-pay-legend-label">{{ $provider['label'] }}<small>{{ $provider['count'] }} paiement{{ $provider['count'] > 1 ? 's' : '' }}</small></span>
                                <strong>{{ $provider['gross'] > 0 || $provider['net'] > 0 ? $money($provider['net']) : 'Offert' }}</strong>
                                <small class="adm-pay-legend-share">{{ number_format($provider['percent'], 1, ',', ' ') }} %</small>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    </div>

    <div class="adm-pay-grid-three">
        <section class="adm-card" aria-labelledby="pay-status-title">
            <header class="adm-card-head">
                <div>
                    <h2 id="pay-status-title">Statuts des paiements</h2>
                    <p>Répartition sur {{ $periodLabel }}</p>
                </div>
            </header>
            <div class="adm-pay-status-list">
                @foreach ($statusBreakdown as $status)
                    <div class="adm-pay-stat-row">
                        <div class="adm-pay-stat-head">
                            <span><i class="adm-pay-status-dot" style="--c: {{ $status['color'] }}"></i>{{ $status['label'] }}</span>
                            <strong>{{ number_format($status['count'], 0, ',', ' ') }}<small>{{ number_format($status['percent'], 1, ',', ' ') }} %</small></strong>
                        </div>
                        <div class="adm-pay-track">
                            <span style="width: {{ $status['count'] > 0 ? max(2, $status['percent']) : 0 }}%; --c: {{ $status['color'] }}"></span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="adm-card" aria-labelledby="pay-plan-title">
            <header class="adm-card-head">
                <div>
                    <h2 id="pay-plan-title">Ventes par forfait</h2>
                    <p>Classement sur {{ $periodLabel }}</p>
                </div>
            </header>
            @forelse ($planBreakdown as $plan)
                <div class="adm-pay-rank">
                    <div class="adm-pay-rank-head">
                        <span>{{ $plan['name'] }}</span>
                        <strong>{{ $plan['net'] > 0 ? $money($plan['net']) : 'Offert' }}</strong>
                    </div>
                    <div class="adm-pay-track">
                        <span style="width: {{ $plan['bar'] }}%"></span>
                    </div>
                    <small>{{ $plan['count'] }} vente{{ $plan['count'] > 1 ? 's' : '' }} · {{ number_format($plan['percent'], 1, ',', ' ') }} % du total</small>
                </div>
            @empty
                <div class="adm-empty"><span class="icon icon-tag" aria-hidden="true"></span><p>Aucune vente sur la période.</p></div>
            @endforelse
        </section>

        <section class="adm-card" aria-labelledby="pay-mode-title">
            <header class="adm-card-head">
                <div>
                    <h2 id="pay-mode-title">Modes et devises</h2>
                    <p>Répartition des transactions</p>
                </div>
            </header>
            <div class="adm-pay-split">
                <div class="adm-pay-split-col">
                    <h3>Mode de paiement</h3>
                    @forelse ($modeBreakdown as $mode)
                        <div class="adm-pay-mini">
                            <div class="adm-pay-mini-head">
                                <span><i class="adm-pay-status-dot" style="--c: {{ $mode['color'] }}"></i>{{ $mode['label'] }}</span>
                                <strong>{{ $mode['net'] > 0 ? $money($mode['net']) : $mode['count'].' tx' }}</strong>
                            </div>
                            <div class="adm-pay-track">
                                <span style="width: {{ max(2, $mode['percent']) }}%; --c: {{ $mode['color'] }}"></span>
                            </div>
                            <small>{{ $mode['count'] }} transaction{{ $mode['count'] > 1 ? 's' : '' }} · {{ number_format($mode['percent'], 1, ',', ' ') }} %</small>
                        </div>
                    @empty
                        <p class="adm-muted">Aucune donnée.</p>
                    @endforelse
                </div>
                <div class="adm-pay-split-col">
                    <h3>Devises</h3>
                    @forelse ($currencyRows as $row)
                        <a class="adm-pay-currency-row {{ $row['code'] === $currency ? 'is-active' : '' }}" href="{{ route('admin.payments', ['period' => $period, 'currency' => $row['code']]) }}">
                            <span>
                                <strong>{{ strtoupper($row['code']) }}</strong>
                                <small>{{ $row['count'] }} transaction{{ $row['count'] > 1 ? 's' : '' }} · à vie {{ \App\Models\Enrollment::formatMoney($row['lifetime_net'], $row['code']) }}</small>
                            </span>
                            <strong>{{ \App\Models\Enrollment::formatMoney($row['net'], $row['code']) }}</strong>
                        </a>
                    @empty
                        <p class="adm-muted">Aucune devise.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    <div class="adm-pay-grid-bottom">
        <section class="adm-card adm-card-flush" aria-labelledby="pay-top-title">
            <header class="adm-card-head">
                <div>
                    <h2 id="pay-top-title">Meilleurs clients</h2>
                    <p>Par montant net · {{ $periodLabel }}</p>
                </div>
            </header>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead><tr><th>Client</th><th class="is-num">Paiements</th><th>Total net</th><th>Dernier paiement</th></tr></thead>
                    <tbody>
                        @forelse ($topCustomers as $customer)
                            <tr>
                                <td>
                                    <strong>{{ $customer['name'] }}</strong>
                                    @if ($customer['email'])<small class="adm-sub">{{ $customer['email'] }}</small>@endif
                                </td>
                                <td class="is-num">{{ $customer['count'] }}</td>
                                <td><strong class="adm-amount">{{ $money($customer['net']) }}</strong></td>
                                <td>{{ $customer['last_paid_at']?->translatedFormat('j M Y') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="adm-empty"><span class="icon icon-users-round" aria-hidden="true"></span><p>Aucun client payant sur la période.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="adm-card adm-card-flush" aria-labelledby="pay-recent-title">
            <header class="adm-card-head">
                <div>
                    <h2 id="pay-recent-title">Dernières transactions</h2>
                    <p>Toutes périodes confondues</p>
                </div>
                <a class="adm-link" href="{{ route('admin.payments.transactions') }}">Tout voir <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
            </header>
            <div class="adm-table-wrap">
                <table class="adm-table adm-dashboard-table">
                    <thead><tr><th>Client et forfait</th><th>Montant</th><th>Statut</th><th>Date</th></tr></thead>
                    <tbody>
                        @forelse ($recentPayments as $payment)
                            <tr>
                                <td>
                                    <strong>{{ $payment->user?->name ?? 'Compte supprimé' }}</strong>
                                    <small class="adm-sub">{{ $payment->plan?->name ?? '—' }} · {{ $payment->paymentProviderLabel() }}</small>
                                </td>
                                <td><strong class="adm-amount">{{ \App\Models\Enrollment::formatMoney($payment->payment_amount_minor ?? $payment->amount_cents, $payment->payment_currency ?? $payment->currency) }}</strong></td>
                                <td><span class="adm-pill {{ $statusTone[$payment->payment_status] ?? 'pill-neutral' }}">{{ \App\Models\Enrollment::PAYMENT_STATUSES[$payment->payment_status] ?? 'À vérifier' }}</span></td>
                                <td>
                                    <span class="adm-date-cell">{{ $payment->created_at?->translatedFormat('j M Y') }}<small>{{ $payment->created_at?->format('H:i') }}</small></span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="adm-empty"><span class="icon icon-receipt-text" aria-hidden="true"></span><p>Aucune transaction.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
