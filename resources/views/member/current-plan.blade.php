<section class="member-plan-summary" aria-labelledby="current-plan-title">
    <div>
        <p class="member-plan-label"><span class="icon icon-layers" aria-hidden="true"></span>Forfait actuel</p>
        <h2 id="current-plan-title">{{ $enrollment?->plan->name ?? 'Aucun forfait actif' }}</h2>
        @if ($enrollment)
            <p>
                {{ $enrollment->plan->formatted_price }} {{ strtoupper($enrollment->plan->currency) }} · {{ $enrollment->plan->accessDurationLabel() }} ·
                {{ $enrollment->expires_at ? 'valable jusqu’au '.$enrollment->expires_at->translatedFormat('j F Y') : 'accès sans échéance' }}
            </p>
            @if ($enrollment->plan->isFormation())
                @php($lessonService = app(\App\Services\FormationLessonService::class))
                <p><strong>{{ $lessonService->remainingFor($enrollment) }} cours restants</strong> sur {{ $lessonService->totalFor($enrollment) }} achetés</p>
            @endif
        @else
            <p>Choisissez un forfait pour accéder à vos séries d’entraînement.</p>
        @endif
    </div>
    @unless (request()->routeIs('member.plans'))
        <a class="button button-white" href="{{ route('member.plans') }}">
            {{ $enrollment ? 'Mettre à niveau' : 'Choisir un mode de paiement' }}
            <span class="icon icon-arrow-right" aria-hidden="true"></span>
        </a>
    @endunless
</section>
