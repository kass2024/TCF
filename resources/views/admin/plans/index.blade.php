@extends('layouts.admin')

@section('content')
    @php
        $groupIcons = ['formations' => 'graduation-cap', 'entrainement' => 'clipboard-check'];
        $groupHints = ['formations' => 'Séances avec un formateur', 'entrainement' => 'Tests CE / CO et expression écrite et orale'];
        $grouped = $plans->groupBy(fn ($plan) => $plan->group_key === 'simulateur' ? 'entrainement' : $plan->group_key);
        $activePlans = $plans->where('active', true)->count();
        $totalSales = $plans->sum('sales_count');
        $minPrice = $plans->min('price_cents');
        $maxPrice = $plans->max('price_cents');
        $currency = strtoupper($plans->first()?->currency ?? 'CAD');
        $money = fn (int $cents) => number_format($cents / 100, 2, ',', ' ');
    @endphp

    <div class="adm-page-head">
        <div>
            <h1>Forfaits</h1>
            <p>Gérez les noms, les prix et la durée d’accès des forfaits.</p>
        </div>
        <a class="adm-btn adm-btn-outline" href="{{ route('home') }}#tarifs" target="_blank" rel="noopener">
            <span class="icon icon-external-link" aria-hidden="true"></span>Voir les tarifs
        </a>
    </div>

    <div class="adm-kpis adm-kpis-compact">
        <div class="adm-kpi" data-reveal>
            <span class="adm-kpi-icon tone-emerald"><span class="icon icon-tag" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Forfaits</span>
            <strong>{{ $plans->count() }}</strong>
            <span class="adm-kpi-foot">{{ $grouped->count() }} catégories</span>
        </div>
        <div class="adm-kpi" data-reveal>
            <span class="adm-kpi-icon tone-forest"><span class="icon icon-badge-check" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Actifs à la vente</span>
            <strong>{{ $activePlans }}</strong>
            <span class="adm-kpi-foot">
                @if ($plans->count() - $activePlans > 0)
                    <span class="adm-trend is-alert">{{ $plans->count() - $activePlans }} inactif{{ $plans->count() - $activePlans > 1 ? 's' : '' }}</span>
                @else
                    Tous visibles
                @endif
            </span>
        </div>
        <div class="adm-kpi" data-reveal>
            <span class="adm-kpi-icon tone-navy"><span class="icon icon-receipt-text" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Ventes confirmées</span>
            <strong>{{ $totalSales }}</strong>
            <span class="adm-kpi-foot">Tous forfaits confondus</span>
        </div>
        <div class="adm-kpi" data-reveal>
            <span class="adm-kpi-icon tone-mint"><span class="icon icon-wallet" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Fourchette de prix</span>
            <strong class="adm-kpi-range">{{ $plans->isNotEmpty() ? $money($minPrice).' – '.$money($maxPrice) : '—' }}</strong>
            <span class="adm-kpi-foot">{{ $currency }}</span>
        </div>
    </div>

    <section class="adm-card adm-card-flush" data-filter-scope data-filter-noun="forfait">
        <div class="adm-toolbar">
            <label class="adm-search">
                <span class="icon icon-search" aria-hidden="true"></span>
                <input type="search" placeholder="Rechercher un forfait…" aria-label="Rechercher un forfait" autocomplete="off" data-filter-input>
            </label>
            <div class="adm-segment" role="group" aria-label="Catégorie" data-filter-chips>
                <label><input type="radio" name="pfilter" value="all" checked><span>Tous</span></label>
                @foreach ($grouped->keys() as $key)
                    <label><input type="radio" name="pfilter" value="{{ $key }}"><span>{{ $groupLabels[$key] ?? ucfirst($key) }}</span></label>
                @endforeach
            </div>
        </div>
        <p class="adm-filter-count" data-filter-count aria-live="polite"></p>

        <div class="adm-plan-groups">
            @forelse ($grouped as $key => $groupPlans)
                <div class="adm-plan-group" data-filter-group="{{ $key }}">
                    <header class="adm-plan-group-head">
                        <span class="adm-series-icon"><span class="icon icon-{{ $groupIcons[$key] ?? 'tag' }}" aria-hidden="true"></span></span>
                        <div>
                            <h2>{{ $groupLabels[$key] ?? ucfirst($key) }}</h2>
                            <p>{{ $groupHints[$key] ?? '' }} · {{ $groupPlans->count() }} forfait{{ $groupPlans->count() > 1 ? 's' : '' }}</p>
                        </div>
                    </header>
                    <div class="adm-plan-grid">
                        @foreach ($groupPlans as $plan)
                            @php([$whole, $cents] = explode(',', number_format($plan->price_cents / 100, 2, ',', ' ')))
                            <article class="adm-plan-card {{ $plan->active ? '' : 'is-inactive' }}"
                                     data-filter-item data-search="{{ mb_strtolower($plan->name.' '.($groupLabels[$key] ?? $key)) }}" data-group="{{ $key }}">
                                <div class="adm-plan-card-top">
                                    <h3>{{ $plan->name }}</h3>
                                    <span class="adm-pill {{ $plan->active ? 'pill-success' : 'pill-danger' }}">
                                        <span class="adm-dot {{ $plan->active ? 'is-on' : 'is-off' }}"></span>{{ $plan->active ? 'Actif' : 'Inactif' }}
                                    </span>
                                </div>
                                <p class="adm-plan-price">
                                    <strong>{{ $whole }}</strong><span>,{{ $cents }} {{ strtoupper($plan->currency) }}</span>
                                </p>
                                <ul class="adm-plan-facts">
                                    <li><span class="icon icon-calendar-days" aria-hidden="true"></span>{{ $plan->accessDurationLabel() }}</li>
                                    @if ($plan->usage_limit)
                                        <li><span class="icon icon-ticket-check" aria-hidden="true"></span>{{ $plan->usage_limit }} {{ $plan->usage_limit === 1 ? 'utilisation' : 'utilisations' }}</li>
                                    @endif
                                </ul>
                                <div class="adm-plan-stats">
                                    <a href="{{ route('admin.payments.transactions', ['q' => $plan->name]) }}" title="Ventes confirmées">
                                        <strong>{{ $plan->sales_count }}</strong><small>vente{{ $plan->sales_count > 1 ? 's' : '' }}</small>
                                    </a>
                                    <span>
                                        <strong>{{ $plan->active_count }}</strong><small>accès actif{{ $plan->active_count > 1 ? 's' : '' }}</small>
                                    </span>
                                </div>
                                <div class="adm-plan-actions">
                                    <a class="adm-btn adm-btn-primary adm-btn-sm" href="{{ $plan->group_key === 'formations' ? route('admin.formation-plans.edit', $plan) : route('admin.plans.edit', $plan) }}" aria-label="Modifier {{ $plan->name }}">
                                        <span class="icon icon-pen-line" aria-hidden="true"></span>Modifier
                                    </a>
                                    @if ($plan->active)
                                        <a class="adm-icon-btn" href="{{ route('forfait', $plan->slug) }}" target="_blank" rel="noopener" title="Voir la page de paiement" aria-label="Voir la page de paiement de {{ $plan->name }}">
                                            <span class="icon icon-external-link" aria-hidden="true"></span>
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" data-confirm="Supprimer ce forfait ?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="adm-icon-btn" type="submit" title="Supprimer" aria-label="Supprimer {{ $plan->name }}">
                                            <span class="icon icon-trash-2" aria-hidden="true"></span>
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="adm-empty adm-empty-lg"><span class="icon icon-tag" aria-hidden="true"></span><p>Aucun forfait disponible.</p></div>
            @endforelse
        </div>
        <div class="adm-empty adm-filter-empty" data-filter-empty hidden><span class="icon icon-search" aria-hidden="true"></span><p>Aucun forfait ne correspond.</p></div>
    </section>
@endsection
