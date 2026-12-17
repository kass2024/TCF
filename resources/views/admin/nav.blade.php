<nav class="admin-nav" aria-label="Administration">
    <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Tableau de bord</a>
    <a href="{{ route('admin.payments') }}" @if (request()->routeIs('admin.payments')) aria-current="page" @endif>Paiements</a>
    <a href="{{ route('admin.tests') }}" @if (request()->routeIs('admin.tests')) aria-current="page" @endif>Tests</a>
    <a href="{{ route('admin.enrollments') }}" @if (request()->routeIs('admin.enrollments')) aria-current="page" @endif>Inscriptions</a>
    <a href="{{ route('dashboard') }}">Mon espace</a>
    <a href="{{ route('home') }}">Retour au site</a>
</nav>
