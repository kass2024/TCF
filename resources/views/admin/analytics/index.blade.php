@extends('layouts.admin')

@section('content')
    @php
        $m = $data['metrics'];
        $funnelMax = max(1, $data['funnel']['visitors']);
        $durationLabel = fn (?int $seconds) => $seconds === null ? '—' : ($seconds >= 60 ? intdiv($seconds, 60).' min '.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT).' s' : $seconds.' s');
    @endphp

    <div class="adm-page-head">
        <div>
            <h1>Analytique des visiteurs</h1>
            <p>Qui visite le site, depuis où, par quel canal et jusqu’où — y compris les visiteurs qui ne s’inscrivent pas.</p>
        </div>
        <div class="adm-segment" role="group" aria-label="Période">
            @foreach ([7 => '7 jours', 30 => '30 jours', 90 => '90 jours'] as $period => $label)
                <a class="adm-btn {{ $data['days'] === $period ? 'adm-btn-primary' : 'adm-btn-outline' }} adm-btn-sm" href="{{ route('admin.analytics.index', ['period' => $period]) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="adm-kpis adm-kpis-compact">
        <div class="adm-kpi" data-reveal><span class="adm-kpi-icon tone-emerald"><span class="icon icon-users-round" aria-hidden="true"></span></span><span class="adm-kpi-label">Visiteurs uniques</span><strong>{{ number_format($m['visitors'], 0, ',', ' ') }}</strong><span class="adm-kpi-foot">{{ $m['new_visitors'] }} nouveaux · {{ $m['returning_visitors'] }} fidèles</span></div>
        <div class="adm-kpi" data-reveal><span class="adm-kpi-icon tone-forest"><span class="icon icon-eye" aria-hidden="true"></span></span><span class="adm-kpi-label">Pages vues</span><strong>{{ number_format($m['pageviews'], 0, ',', ' ') }}</strong><span class="adm-kpi-foot">{{ $m['avg_pages'] }} pages / visiteur</span></div>
        <div class="adm-kpi" data-reveal><span class="adm-kpi-icon tone-navy"><span class="icon icon-clock" aria-hidden="true"></span></span><span class="adm-kpi-label">Temps moyen / page</span><strong>{{ $durationLabel($m['avg_duration']) }}</strong><span class="adm-kpi-foot">Rebond : {{ $m['bounce_rate'] }} %</span></div>
        <div class="adm-kpi" data-reveal><span class="adm-kpi-icon tone-mint"><span class="icon icon-target" aria-hidden="true"></span></span><span class="adm-kpi-label">En ligne maintenant</span><strong>{{ $m['live'] }}</strong><span class="adm-kpi-foot">{{ $m['identified'] }} visiteurs identifiés · {{ $m['converted'] }} convertis</span></div>
    </div>

    <div class="adm-analytics-grid">
        <section class="adm-card" aria-labelledby="analytics-trend-title">
            <header class="adm-card-head"><div><h2 id="analytics-trend-title">Trafic quotidien</h2><p>Pages vues par jour sur {{ $data['days'] }} jours</p></div></header>
            <div class="adm-chart" role="img" aria-label="Pages vues par jour">
                <div class="adm-chart-grid" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                <ol class="adm-chart-bars adm-analytics-bars">
                    @foreach ($data['daily'] as $day)
                        <li class="{{ $loop->last ? 'is-today' : '' }}" title="{{ $day['date'] }} : {{ $day['pageviews'] }} pages · {{ $day['visitors'] }} visiteurs">
                            <span class="adm-chart-bar" style="--h: {{ max(4, round($day['pageviews'] * 100 / $data['chartMax'])) }}%">
                                @if ($day['pageviews'] > 0)<b>{{ $day['pageviews'] }}</b>@endif
                            </span>
                            @if ($data['days'] <= 30 || $loop->iteration % 5 === 1)<small>{{ $day['label'] }}</small>@endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="adm-card" aria-labelledby="analytics-funnel-title">
            <header class="adm-card-head"><div><h2 id="analytics-funnel-title">Tunnel de conversion</h2><p>Visiteurs → comptes → clients payants</p></div></header>
            <div class="adm-funnel">
                <div class="adm-funnel-row">
                    <span>Visiteurs</span><strong>{{ $data['funnel']['visitors'] }}</strong>
                    <div class="adm-funnel-track"><span style="width:100%"></span></div>
                </div>
                <div class="adm-funnel-row">
                    <span>Identifiés (compte)</span><strong>{{ $data['funnel']['identified'] }}</strong>
                    <div class="adm-funnel-track"><span style="width:{{ round($data['funnel']['identified'] * 100 / $funnelMax) }}%"></span></div>
                </div>
                <div class="adm-funnel-row">
                    <span>Clients payants</span><strong>{{ $data['funnel']['converted'] }}</strong>
                    <div class="adm-funnel-track"><span style="width:{{ round($data['funnel']['converted'] * 100 / $funnelMax) }}%"></span></div>
                </div>
            </div>
            <p class="adm-help">Les visiteurs anonymes restent comptés et identifiables par leur parcours, localisation et appareil. Dès qu’ils créent un compte, leur historique est relié à leur nom et e-mail.</p>
        </section>
    </div>

    <div class="adm-analytics-lists">
        <section class="adm-card" aria-labelledby="analytics-sources-title">
            <header class="adm-card-head"><div><h2 id="analytics-sources-title">Sources de trafic</h2><p>D’où viennent vos visiteurs</p></div></header>
            @forelse ($data['sources'] as $source)
                <div class="adm-bar-row"><span>{{ $source['label'] }}</span><div class="adm-bar-track"><span style="width:{{ $source['percent'] }}%"></span></div><strong>{{ $source['count'] }}</strong></div>
            @empty
                <p class="adm-muted">Aucune donnée sur la période.</p>
            @endforelse
        </section>

        <section class="adm-card" aria-labelledby="analytics-countries-title">
            <header class="adm-card-head"><div><h2 id="analytics-countries-title">Pays</h2><p>Localisation des visiteurs</p></div></header>
            @forelse ($data['countries']->take(8) as $country)
                <div class="adm-bar-row"><span>{{ $country['label'] }}</span><div class="adm-bar-track"><span style="width:{{ $country['percent'] }}%"></span></div><strong>{{ $country['count'] }}</strong></div>
            @empty
                <p class="adm-muted">Aucune donnée sur la période.</p>
            @endforelse
        </section>

        <section class="adm-card" aria-labelledby="analytics-cities-title">
            <header class="adm-card-head"><div><h2 id="analytics-cities-title">Villes</h2><p>Principaux bassins de visiteurs</p></div></header>
            @forelse ($data['cities']->take(8) as $city)
                <div class="adm-bar-row"><span>{{ $city['label'] }}</span><div class="adm-bar-track"><span style="width:{{ $city['percent'] }}%"></span></div><strong>{{ $city['count'] }}</strong></div>
            @empty
                <p class="adm-muted">Aucune donnée sur la période.</p>
            @endforelse
        </section>
    </div>

    <div class="adm-analytics-lists">
        <section class="adm-card" aria-labelledby="analytics-pages-title">
            <header class="adm-card-head"><div><h2 id="analytics-pages-title">Pages les plus consultées</h2><p>Contenu qui attire et retient l’attention</p></div></header>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead><tr><th>Page</th><th class="is-num">Vues</th><th class="is-num">Visiteurs</th><th class="is-num">Temps</th><th class="is-num">Scroll</th></tr></thead>
                    <tbody>
                        @forelse ($data['topPages'] as $page)
                            <tr>
                                <td><span class="adm-strong-link">{{ $page->path }}</span></td>
                                <td class="is-num">{{ $page->views }}</td>
                                <td class="is-num">{{ $page->visitors }}</td>
                                <td class="is-num">{{ $durationLabel($page->avg_duration !== null ? (int) round($page->avg_duration) : null) }}</td>
                                <td class="is-num">{{ $page->avg_scroll !== null ? (int) round($page->avg_scroll).' %' : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Aucune page vue sur la période.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="adm-card" aria-labelledby="analytics-tech-title">
            <header class="adm-card-head"><div><h2 id="analytics-tech-title">Appareils, navigateurs et campagnes</h2><p>Comportement et acquisition</p></div></header>
            <div class="adm-tech-grid">
                <div><h3>Appareils</h3>@foreach ($data['devices'] as $item)<div class="adm-bar-row"><span>{{ $item['label'] }}</span><div class="adm-bar-track"><span style="width:{{ $item['percent'] }}%"></span></div><strong>{{ $item['count'] }}</strong></div>@endforeach</div>
                <div><h3>Navigateurs</h3>@foreach ($data['browsers']->take(6) as $item)<div class="adm-bar-row"><span>{{ $item['label'] }}</span><div class="adm-bar-track"><span style="width:{{ $item['percent'] }}%"></span></div><strong>{{ $item['count'] }}</strong></div>@endforeach</div>
                <div>
                    <h3>Campagnes UTM</h3>
                    @forelse ($data['campaigns']->take(6) as $item)<div class="adm-bar-row"><span>{{ $item['label'] }}</span><div class="adm-bar-track"><span style="width:{{ $item['percent'] }}%"></span></div><strong>{{ $item['count'] }}</strong></div>@empty<p class="adm-muted">Aucune campagne UTM.</p>@endforelse
                    <h3 style="margin-top:1rem">Recherches</h3>
                    @forelse ($data['keywords']->take(6) as $item)<div class="adm-bar-row"><span>{{ $item['label'] }}</span><div class="adm-bar-track"><span style="width:{{ $item['percent'] }}%"></span></div><strong>{{ $item['count'] }}</strong></div>@empty<p class="adm-muted">Aucun mot-clé détecté.</p>@endforelse
                </div>
            </div>
        </section>
    </div>

    <section class="adm-card" aria-labelledby="analytics-live-title">
        <header class="adm-card-head"><div><h2 id="analytics-live-title">Visiteurs en ligne</h2><p>Actifs sur les 5 dernières minutes</p></div></header>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Visiteur</th><th>Localisation</th><th>Page actuelle</th><th>Source</th><th>Appareil</th><th>Vu</th></tr></thead>
                <tbody>
                    @forelse ($data['liveVisitors'] as $visitor)
                        <tr>
                            <td><a class="adm-strong-link" href="{{ route('admin.analytics.visitor', $visitor) }}">{{ $visitor->displayName() }}</a>@if ($visitor->user)<small class="adm-sub">{{ $visitor->user->email }}</small>@endif</td>
                            <td>{{ $visitor->locationLabel() }}</td>
                            <td>{{ $visitor->current_page }}</td>
                            <td>{{ \App\Services\Analytics\VisitorAnalyticsService::sourceLabel($visitor->utm_source, $visitor->referrer_host) }}</td>
                            <td>{{ ucfirst($visitor->device) }} · {{ $visitor->browser }}</td>
                            <td>{{ $visitor->last_seen_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="adm-empty"><p>Personne en ligne pour le moment.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="adm-card adm-card-flush" aria-labelledby="analytics-recent-title">
        <header class="adm-card-head"><div><h2 id="analytics-recent-title">Derniers visiteurs</h2><p>Y compris visiteurs non inscrits — cliquez pour voir leur parcours complet</p></div></header>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Visiteur</th><th>Localisation / IP</th><th>Source</th><th>Page d’arrivée</th><th class="is-num">Pages</th><th>Appareil</th><th>Dernière visite</th></tr></thead>
                <tbody>
                    @forelse ($data['recentVisitors'] as $visitor)
                        <tr>
                            <td>
                                <a class="adm-strong-link" href="{{ route('admin.analytics.visitor', $visitor) }}">{{ $visitor->displayName() }}</a>
                                @if ($visitor->user)<small class="adm-sub">{{ $visitor->user->email }}</small>@else<small class="adm-sub">Visiteur non inscrit</small>@endif
                            </td>
                            <td>{{ $visitor->locationLabel() }}<small class="adm-sub">{{ $visitor->ip ?? 'IP inconnue' }}</small></td>
                            <td>{{ \App\Services\Analytics\VisitorAnalyticsService::sourceLabel($visitor->utm_source, $visitor->referrer_host) }}@if ($visitor->referrer_keyword)<small class="adm-sub">« {{ $visitor->referrer_keyword }} »</small>@endif</td>
                            <td>{{ $visitor->landing_page }}</td>
                            <td class="is-num">{{ $visitor->pageviews_count }}</td>
                            <td>{{ ucfirst($visitor->device) }} · {{ $visitor->browser }}</td>
                            <td>{{ $visitor->last_seen_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="adm-empty"><p>Aucun visiteur enregistré sur la période.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
