<nav class="admin-sidebar-nav" aria-label="Administration">
    <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
        <span class="icon icon-layout-dashboard" aria-hidden="true"></span>Tableau de bord
    </a>
    <a href="{{ route('admin.customers') }}" @if (request()->routeIs('admin.customers')) aria-current="page" @endif>
        <span class="icon icon-users-round" aria-hidden="true"></span>Clients
    </a>
    <a href="{{ route('admin.payments') }}" @if (request()->routeIs('admin.payments')) aria-current="page" @endif>
        <span class="icon icon-receipt-text" aria-hidden="true"></span>Paiements
    </a>
    <a href="{{ route('admin.enrollments') }}" @if (request()->routeIs('admin.enrollments')) aria-current="page" @endif>
        <span class="icon icon-clipboard-list" aria-hidden="true"></span>Inscriptions et accès
    </a>
    <a href="{{ route('admin.tests') }}#catalogue" @if (request()->routeIs('admin.tests')) aria-current="page" @endif>
        <span class="icon icon-book-open" aria-hidden="true"></span>Tests
    </a>
    <a href="{{ route('admin.settings') }}" @if (request()->routeIs('admin.settings')) aria-current="page" @endif>
        <span class="icon icon-settings" aria-hidden="true"></span>Réglages
    </a>
    <a href="{{ route('home') }}">
        <span class="icon icon-arrow-up-right" aria-hidden="true"></span>Voir le site
    </a>
</nav>
