@extends('layouts.admin')

@section('content')
    <div class="adm-page-head">
        <div>
            <h1>Gestion des forfaits Formation</h1>
            <p>Créez, modifiez, dupliquez et publiez vos forfaits de cours particuliers. Les forfaits Formation restent séparés de l’Entraînement et du Simulateur.</p>
        </div>
        <div style="display:flex;gap:.55rem;flex-wrap:wrap">
            <a class="adm-btn adm-btn-outline" href="{{ route('admin.lessons.index') }}"><span class="icon icon-calendar-check" aria-hidden="true"></span>Gérer les cours</a>
            <a class="adm-btn adm-btn-primary" href="{{ route('admin.formation-plans.create') }}"><span class="icon icon-plus" aria-hidden="true"></span>+ Créer un forfait</a>
        </div>
    </div>

    <div class="adm-plan-groups">
        <div class="adm-plan-grid">
            @forelse ($plans as $plan)
                @php([$whole, $cents] = explode(',', number_format($plan->price_cents / 100, 2, ',', ' ')))
                <article class="adm-plan-card {{ $plan->active ? '' : 'is-inactive' }}">
                    <div class="adm-plan-card-top">
                        <h3>{{ $plan->name }}</h3>
                        <span class="adm-pill {{ $plan->active ? 'pill-success' : 'pill-danger' }}">
                            <span class="adm-dot {{ $plan->active ? 'is-on' : 'is-off' }}"></span>{{ $plan->active ? 'Actif' : 'Inactif' }}
                        </span>
                    </div>
                    @if ($plan->popular)
                        <span class="adm-pill pill-warning" style="margin-bottom:.45rem">Le plus populaire</span>
                    @endif
                    <p class="adm-plan-price"><strong>{{ $whole }}</strong><span>,{{ $cents }} {{ strtoupper($plan->currency) }}</span></p>
                    <ul class="adm-plan-facts">
                        <li><span class="icon icon-calendar-check" aria-hidden="true"></span>{{ $plan->lessons_count }} cours particuliers</li>
                        <li><span class="icon icon-clock" aria-hidden="true"></span>{{ $plan->lesson_minutes ?? 60 }} minutes par cours</li>
                        <li><span class="icon icon-calendar-days" aria-hidden="true"></span>Valable {{ $plan->duration_days }} jours</li>
                        <li><span class="icon icon-layers" aria-hidden="true"></span>Ordre {{ $plan->sort }}</li>
                    </ul>
                    @if ($plan->description)
                        <p class="adm-sub" style="margin-bottom:.6rem">{{ $plan->description }}</p>
                    @endif
                    <div class="adm-plan-stats">
                        <a href="{{ route('admin.payments.transactions', ['q' => $plan->name]) }}" title="Ventes confirmées">
                            <strong>{{ $plan->sales_count }}</strong><small>vente{{ $plan->sales_count > 1 ? 's' : '' }}</small>
                        </a>
                        <span><strong>{{ $plan->active_count }}</strong><small>accès actif{{ $plan->active_count > 1 ? 's' : '' }}</small></span>
                    </div>
                    <div class="adm-plan-actions" style="flex-wrap:wrap">
                        <a class="adm-btn adm-btn-primary adm-btn-sm" href="{{ route('admin.formation-plans.edit', $plan) }}"><span class="icon icon-pen-line" aria-hidden="true"></span>Modifier</a>
                        <form method="POST" action="{{ route('admin.formation-plans.duplicate', $plan) }}">
                            @csrf
                            <button class="adm-btn adm-btn-outline adm-btn-sm" type="submit"><span class="icon icon-copy" aria-hidden="true"></span>Dupliquer</button>
                        </form>
                        <form method="POST" action="{{ route('admin.formation-plans.toggle', $plan) }}">
                            @csrf
                            <button class="adm-btn adm-btn-outline adm-btn-sm" type="submit"><span class="icon icon-circle-check" aria-hidden="true"></span>{{ $plan->active ? 'Désactiver' : 'Activer' }}</button>
                        </form>
                        @if ($plan->active)
                            <a class="adm-icon-btn" href="{{ route('forfait', $plan->slug) }}" target="_blank" rel="noopener" title="Voir la page de paiement" aria-label="Voir la page de paiement de {{ $plan->name }}"><span class="icon icon-external-link" aria-hidden="true"></span></a>
                        @endif
                        <form method="POST" action="{{ route('admin.formation-plans.destroy', $plan) }}" data-confirm="Supprimer ce forfait ?">
                            @csrf
                            @method('DELETE')
                            <button class="adm-icon-btn" type="submit" title="Supprimer" aria-label="Supprimer {{ $plan->name }}"><span class="icon icon-trash-2" aria-hidden="true"></span></button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="adm-empty adm-empty-lg" style="grid-column:1/-1"><span class="icon icon-graduation-cap" aria-hidden="true"></span><p>Aucun forfait Formation. Créez votre premier forfait.</p></div>
            @endforelse
        </div>
    </div>
@endsection
