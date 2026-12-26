@php
    $pendingPayments = \App\Models\Enrollment::whereNotNull('payment_provider')->where('payment_status', 'pending')->count();
    $pendingCommissions = \App\Models\ReferralCommission::where('status', 'pending')->count();
    $draftSeries = \App\Models\Test::where('published', false)->count();
    $chatCount = \App\Models\AssistantConversation::count();
    $messageCount = \App\Models\ContactMessage::count();
    $testsView = request('view') === 'catalogue' || request()->routeIs('admin.tests.*', 'admin.questions.*') ? 'catalogue' : 'attempts';
    $groups = [
        'Pilotage' => [
            ['admin.dashboard', [], 'layout-dashboard', 'Tableau de bord', request()->routeIs('admin.dashboard'), null],
            ['admin.analytics.index', [], 'activity', 'Analytique', request()->routeIs('admin.analytics.*'), null],
        ],
        'Clients et ventes' => [
            ['admin.customers', [], 'users-round', 'Clients', request()->routeIs('admin.customers'), null],
            ['admin.chats.index', [], 'message-circle', 'Discussions IA', request()->routeIs('admin.chats.*'), $chatCount ?: null],
            ['admin.messages', [], 'mail', 'Messages', request()->routeIs('admin.messages'), $messageCount ?: null],
            ['admin.payments', [], 'receipt-text', 'Paiements', request()->routeIs('admin.payments', 'admin.payments.*', 'admin.promos.*'), $pendingPayments ?: null],
            ['admin.referrals', [], 'handshake', 'Parrainage', request()->routeIs('admin.referrals*'), $pendingCommissions ?: null],
            ['admin.plans.index', [], 'tag', 'Forfaits', request()->routeIs('admin.plans.*'), null],
            ['admin.formation-plans.index', [], 'graduation-cap', 'Forfaits Formation', request()->routeIs('admin.formation-plans.*'), null],
            ['admin.lessons.index', [], 'calendar-check', 'Cours de formation', request()->routeIs('admin.lessons.*'), null],
            ['admin.enrollments', [], 'clipboard-list', 'Inscriptions et accès', request()->routeIs('admin.enrollments'), null],
        ],
        'Contenu' => [
            ['admin.tests', ['view' => 'catalogue'], 'library', 'Banque de tests', request()->routeIs('admin.tests', 'admin.tests.*', 'admin.questions.*') && $testsView === 'catalogue', $draftSeries ?: null],
            ['admin.tests', [], 'activity', 'Tentatives', request()->routeIs('admin.tests') && $testsView === 'attempts', null],
        ],
        'Système' => [
            ['admin.account', [], 'user-round', 'Mon profil', request()->routeIs('admin.account'), null],
            ['admin.settings', [], 'settings', 'Réglages', request()->routeIs('admin.settings'), null],
        ],
    ];
@endphp
<nav class="adm-nav" aria-label="Administration">
    @foreach ($groups as $label => $links)
        <p class="adm-nav-label">{{ $label }}</p>
        <ul>
            @foreach ($links as [$route, $params, $icon, $text, $active, $count])
                <li>
                    <a href="{{ route($route, $params) }}" @if ($active) aria-current="page" @endif>
                        <span class="icon icon-{{ $icon }}" aria-hidden="true"></span>
                        <span class="adm-nav-text">{{ $text }}</span>
                        @if ($count)<span class="adm-nav-count {{ str_starts_with($route, 'admin.payments') ? 'is-alert' : '' }}" title="{{ str_starts_with($route, 'admin.payments') ? 'Paiements en attente' : ($route === 'admin.chats.index' ? 'Discussions enregistrées' : ($route === 'admin.messages' ? 'Messages reçus' : 'Brouillons')) }}">{{ $count }}</span>@endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endforeach
</nav>
