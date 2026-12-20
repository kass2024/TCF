@extends('layouts.admin')

@section('content')
    @php
        $durationLabel = fn (?int $seconds) => $seconds === null ? '—' : ($seconds >= 60 ? intdiv($seconds, 60).' min '.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT).' s' : $seconds.' s');
    @endphp

    <div class="adm-page-head">
        <div>
            <a class="adm-back" href="{{ route('admin.analytics.index') }}"><span class="icon icon-arrow-left" aria-hidden="true"></span>Toute l’analytique</a>
            <h1>{{ $visitor->displayName() }}</h1>
            <p>{{ $visitor->user ? $visitor->user->email : 'Visiteur anonyme' }} · {{ $visitor->locationLabel() }} · {{ ucfirst($visitor->device) }} · {{ $visitor->browser }} sur {{ $visitor->os }}</p>
        </div>
        <span class="adm-pill {{ $visitor->last_seen_at && $visitor->last_seen_at->gte(now()->subMinutes(5)) ? 'pill-success' : 'pill-neutral' }}">{{ $visitor->last_seen_at?->diffForHumans() ?? '—' }}</span>
    </div>

    <div class="adm-analytics-grid">
        <section class="adm-card">
            <header class="adm-card-head"><div><h2>Identité et localisation</h2><p>Données de visite</p></div></header>
            <dl class="adm-detail-list">
                <div><dt>Nom</dt><dd>{{ $visitor->user?->name ?? 'Visiteur non inscrit' }}</dd></div>
                <div><dt>E-mail</dt><dd>{{ $visitor->user?->email ?? '—' }}</dd></div>
                <div><dt>Identifiant visiteur</dt><dd>{{ $visitor->uuid }}</dd></div>
                <div><dt>IP</dt><dd>{{ $visitor->ip ?? '—' }}</dd></div>
                <div><dt>Pays / ville</dt><dd>{{ $visitor->locationLabel() }}</dd></div>
                <div><dt>Fournisseur / ISP</dt><dd>{{ $visitor->isp ?? '—' }}</dd></div>
                <div><dt>Appareil</dt><dd>{{ ucfirst($visitor->device) }} · {{ $visitor->browser }} · {{ $visitor->os }}</dd></div>
                <div><dt>Première visite</dt><dd>{{ $visitor->first_seen_at?->translatedFormat('j F Y, H:i') }}</dd></div>
                <div><dt>Dernière visite</dt><dd>{{ $visitor->last_seen_at?->translatedFormat('j F Y, H:i') }}</dd></div>
                <div><dt>Visites / pages</dt><dd>{{ $visitor->visits_count }} visite(s) · {{ $visitor->pageviews_count }} page(s)</dd></div>
            </dl>
        </section>

        <section class="adm-card">
            <header class="adm-card-head"><div><h2>Acquisition</h2><p>D’où vient ce visiteur</p></div></header>
            <dl class="adm-detail-list">
                <div><dt>Source</dt><dd>{{ \App\Services\Analytics\VisitorAnalyticsService::sourceLabel($visitor->utm_source, $visitor->referrer_host) }}</dd></div>
                <div><dt>Site référent</dt><dd>{{ $visitor->referrer_host ?? 'Direct / inconnu' }}</dd></div>
                <div><dt>Mot-clé</dt><dd>{{ $visitor->referrer_keyword ?? '—' }}</dd></div>
                <div><dt>Page d’arrivée</dt><dd>{{ $visitor->landing_page ?? '—' }}</dd></div>
                <div><dt>Campagne</dt><dd>{{ $visitor->utm_campaign ?? '—' }}</dd></div>
                <div><dt>Medium / source UTM</dt><dd>{{ trim(($visitor->utm_medium ?? '—').' / '.($visitor->utm_source ?? '—')) }}</dd></div>
                <div><dt>Contenu / terme</dt><dd>{{ trim(($visitor->utm_content ?? '—').' / '.($visitor->utm_term ?? '—')) }}</dd></div>
            </dl>
            @if ($visitor->referrer)
                <p class="adm-help" style="margin-top:.75rem">Référent complet : <span style="overflow-wrap:anywhere">{{ $visitor->referrer }}</span></p>
            @endif
        </section>
    </div>

    <section class="adm-card adm-card-flush">
        <header class="adm-card-head"><div><h2>Parcours de navigation</h2><p>{{ $visitor->pageviews->count() }} page(s) enregistrée(s)</p></div></header>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Date</th><th>Page</th><th>Référent</th><th class="is-num">Temps</th><th class="is-num">Scroll</th></tr></thead>
                <tbody>
                    @forelse ($visitor->pageviews as $pageview)
                        <tr>
                            <td>{{ $pageview->visited_at?->translatedFormat('j M Y, H:i:s') }}</td>
                            <td><span class="adm-strong-link">{{ $pageview->path }}</span>@if ($pageview->route_name)<small class="adm-sub">{{ $pageview->route_name }}</small>@endif</td>
                            <td>{{ $pageview->referrer_host ?? 'Direct' }}</td>
                            <td class="is-num">{{ $durationLabel($pageview->duration_seconds) }}</td>
                            <td class="is-num">{{ $pageview->scroll_depth !== null ? $pageview->scroll_depth.' %' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="adm-empty"><p>Aucune page enregistrée.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
