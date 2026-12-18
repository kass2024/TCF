<section class="member-plan-summary" aria-labelledby="current-plan-title">
    <div>
        <p class="member-plan-label"><span class="icon icon-layers" aria-hidden="true"></span>Forfait actuel</p>
        <h2 id="current-plan-title">{{ $enrollment?->plan->name ?? 'Aucun forfait actif' }}</h2>
        @if ($enrollment)
            <p>{{ $enrollment->expires_at ? 'Valable jusqu’au '.$enrollment->expires_at->translatedFormat('j F Y') : 'Accès sans échéance' }}</p>
        @else
            <p>Choisissez un forfait pour accéder à vos séries d’entraînement.</p>
        @endif
    </div>
    @unless (request()->routeIs('member.plans'))
        <a class="button button-white" href="{{ route('member.plans') }}">
            {{ $enrollment ? 'Passer à un forfait supérieur' : 'Choisir un mode de paiement' }}
            <span class="icon icon-arrow-right" aria-hidden="true"></span>
        </a>
    @endunless
</section>
