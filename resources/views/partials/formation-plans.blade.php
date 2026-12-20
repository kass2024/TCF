@php($plans = $plans ?? [])

<div class="fp-grid">
    @forelse ($plans as $plan)
        @php([$whole, $cents] = array_pad(explode(',', $plan['price']), 2, '00'))
        <article class="fp-card {{ $plan['popular'] ? 'is-popular' : '' }}">
            @if ($plan['popular'])
                <span class="fp-badge">LE PLUS POPULAIRE</span>
            @endif
            <p class="fp-kicker">Formation individuelle avec un professeur</p>
            <h3 class="fp-name">{{ $plan['name'] }}</h3>
            <p class="fp-price" aria-label="{{ $plan['price'] }} dollars canadiens">
                <span aria-hidden="true">$</span><strong aria-hidden="true">{{ $whole }}</strong><span aria-hidden="true">,{{ $cents }}</span>
                <small>CAD</small>
            </p>
            @if (! empty($plan['description']))
                <p class="fp-description">{{ $plan['description'] }}</p>
            @endif
            <ul class="fp-meta" aria-label="Détails du forfait">
                <li><span class="icon icon-calendar-check" aria-hidden="true"></span><strong>{{ $plan['lessons_count'] ?? 0 }} cours particuliers</strong></li>
                <li><span class="icon icon-clock" aria-hidden="true"></span>{{ $plan['lesson_minutes'] ?? 60 }} minutes par cours</li>
                <li><span class="icon icon-calendar-days" aria-hidden="true"></span>Valable {{ $plan['duration_days'] ?? 30 }} jours</li>
            </ul>
            <ul class="fp-features" role="list">
                @foreach ($plan['features'] ?? [] as $feature)
                    <li><span class="icon icon-check" aria-hidden="true"></span>{{ $feature }}</li>
                @endforeach
            </ul>
            <a class="fp-cta" href="{{ route('forfait', $plan['slug']) }}">Choisir ce forfait <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </article>
    @empty
        <p class="fp-empty">Les forfaits de formation seront bientôt disponibles.</p>
    @endforelse
</div>
