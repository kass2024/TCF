<nav class="member-nav" aria-label="Navigation de l’espace candidat">
    @foreach ([
        ['dashboard', 'layout-dashboard', 'Vue d’ensemble'],
        ['member.tests', 'book-open', 'Banque de tests'],
        ['member.results', 'clipboard-list', 'Résultats'],
        ['member.profile', 'target', 'Profil TCF'],
        ['member.lessons', 'calendar-check', 'Mes cours'],
        ['member.plans', 'layers', 'Mon forfait'],
        ['member.billing', 'receipt-text', 'Facturation et paiements'],
    ] as [$route, $icon, $label])
        <a href="{{ route($route) }}" @if (request()->routeIs($route) || ($route === 'member.results' && (request()->routeIs('member.result') || request()->routeIs('member.certificate')))) aria-current="page" @endif>
            <span class="icon icon-{{ $icon }}" aria-hidden="true"></span>{{ $label }}
        </a>
    @endforeach
</nav>
