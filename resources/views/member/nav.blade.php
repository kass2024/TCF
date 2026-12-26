<nav class="figma-member-nav" aria-label="Navigation de l’espace candidat">
    @foreach ([
        ['dashboard', 'layout-dashboard', 'Tableau de bord', 'Accueil'],
        ['member.tests', 'book-open', 'Tests', 'Tests'],
        ['member.results', 'clipboard-list', 'Résultats', 'Résultats'],
        ['member.referrals', 'handshake', 'Parrainage', 'Parrainage'],
        ['page', 'message-circle', 'Sujets récents', 'Sujets'],
    ] as [$destination, $icon, $label, $shortLabel])
        @php($active = request()->routeIs($destination) || ($destination === 'member.results' && request()->routeIs('member.result', 'member.certificate')))
        <a href="{{ $destination === 'page' ? route('page', 'expression-ecrite') : route($destination) }}" @if ($active) aria-current="page" @endif>
            <span class="icon icon-{{ $icon }}" aria-hidden="true"></span><span class="figma-nav-long">{{ $label }}</span><span class="figma-nav-short">{{ $shortLabel }}</span>
        </a>
    @endforeach
</nav>
