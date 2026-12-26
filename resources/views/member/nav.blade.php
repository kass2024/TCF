@php
    $navigation = [
        'Préparation' => [
            ['dashboard', [], 'layout-dashboard', 'Tableau de bord'],
            ['member.tests', [], 'book-open', 'Tests d’entraînement'],
            ['member.lessons', [], 'graduation-cap', 'Mes cours'],
            ['member.results', [], 'clipboard-list', 'Résultats'],
            ['member.profile', [], 'target', 'Profil TCF'],
            ['page', ['expression-ecrite'], 'message-circle', 'Sujets récents'],
            ['simulator', [], 'sparkles', 'Simulateur'],
        ],
        'Compte' => [
            ['member.account', [], 'user-round', 'Mon compte'],
            ['member.plans', [], 'layers', 'Mon forfait'],
            ['member.billing', [], 'receipt-text', 'Facturation et paiements'],
            ['member.referrals', [], 'handshake', 'Parrainage'],
        ],
    ];
@endphp

<nav class="portal-nav" aria-label="Rubriques de l’espace candidat">
    @foreach ($navigation as $group => $links)
        <div class="portal-nav-group" role="group" aria-label="{{ $group }}">
            <p class="portal-nav-label" aria-hidden="true">{{ $group }}</p>
            @foreach ($links as [$destination, $parameters, $icon, $label])
                @php
                    $active = request()->routeIs($destination)
                        || ($destination === 'member.results' && request()->routeIs('member.result', 'member.certificate'));
                @endphp
                <a href="{{ route($destination, $parameters) }}" @if ($active) aria-current="page" @endif>
                    <span class="icon icon-{{ $icon }}" aria-hidden="true"></span>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </div>
    @endforeach
</nav>
