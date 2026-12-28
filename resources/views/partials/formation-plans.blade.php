@php
    $plans = $plans ?? [];
    $isFormation = $isFormation ?? true;
@endphp

<div class="fp-grid {{ count($plans) === 4 ? 'fp-grid-four' : '' }}">
    @forelse ($plans as $plan)
        @php($features = $plan['features'] ?? [])
        <article class="fp-card {{ $plan['popular'] ? 'is-popular' : '' }}">
            <header>
                <h3 class="fp-name">{{ $plan['name'] }}</h3>
                @if ($plan['popular'])<span class="fp-badge">Le plus populaire</span>@endif
            </header>
            <p class="fp-kicker">{{ $isFormation ? 'Cours particuliers avec un professeur' : $plan['access_duration'] }}</p>
            <p class="fp-price" aria-label="{{ $plan['price'] }} {{ $plan['currency'] ?? 'USD' }}">{{ $plan['price'] }} <small>{{ $plan['currency'] ?? 'USD' }}</small></p>
            <p class="fp-billing">Paiement unique · aucun renouvellement automatique</p>
            @if ($plan['description'])
                <p class="fp-description">{{ $plan['description'] }}</p>
            @endif
            @if ($isFormation)
                <ul class="fp-meta" aria-label="Détails du forfait">
                    @if ($plan['lessons_count'])
                        <li aria-label="{{ $plan['lessons_count'] }} cours particuliers"><strong>{{ $plan['lessons_count'] }}</strong><span>cours</span></li>
                    @endif
                    @if ($plan['lesson_minutes'])
                        <li aria-label="{{ $plan['lesson_minutes'] }} minutes par cours"><strong>{{ $plan['lesson_minutes'] }}</strong><span>min par cours</span></li>
                    @endif
                    <li><strong>{{ $plan['duration_days'] ?: '∞' }}</strong><span>{{ $plan['duration_days'] ? 'jours d’accès' : 'accès illimité' }}</span></li>
                </ul>
            @endif
            <a class="fp-cta" href="{{ route('forfait', $plan['slug']) }}">Choisir ce forfait</a>
            @if ($features)
                <ul class="fp-features" role="list">
                    @foreach (array_slice($features, 0, 5) as $feature)
                        <li><span class="icon icon-check" aria-hidden="true"></span>{{ $feature }}</li>
                    @endforeach
                </ul>
                @if (count($features) > 5)
                    <details class="fp-more">
                        <summary>Voir les {{ count($features) }} points inclus</summary>
                        <ul class="fp-features" role="list">
                            @foreach (array_slice($features, 5) as $feature)
                                <li><span class="icon icon-check" aria-hidden="true"></span>{{ $feature }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            @endif
        </article>
    @empty
        <p class="fp-empty">Les forfaits seront bientôt disponibles.</p>
    @endforelse
</div>
