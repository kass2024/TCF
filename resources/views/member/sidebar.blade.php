<div class="portal-sidebar-inner">
    <div class="portal-sidebar-heading">
        <a class="portal-brand" href="{{ route('dashboard') }}">
            <img src="{{ asset('media/design/figma-logo.webp') }}" alt="Réussir TCF-TEF Canada" width="158" height="50">
        </a>
        @if ($drawer)
            <form method="dialog">
                <button class="portal-drawer-close" type="submit" aria-label="Fermer le menu" autofocus>
                    <span class="icon icon-x" aria-hidden="true"></span>
                </button>
            </form>
        @endif
    </div>
    @include('member.nav')
    <div class="portal-sidebar-footer">
        <a class="portal-sidebar-plan" href="{{ route('member.plans') }}">
            <span class="portal-sidebar-plan-icon icon icon-layers" aria-hidden="true"></span>
            <span class="portal-sidebar-plan-copy">
                <small>{{ $memberPlan ? 'Forfait actuel' : 'Accès aux tests' }}</small>
                <strong>{{ $memberPlan?->name ?? 'Aucun forfait actif' }}</strong>
                @if ($memberPlan && $memberDays !== null)
                    <span>{{ $memberDays }} {{ $memberDays === 1 ? 'jour restant' : 'jours restants' }}</span>
                @elseif ($memberPlan)
                    <span>Accès sans échéance</span>
                @else
                    <span>Choisir un forfait</span>
                @endif
            </span>
            <span class="icon icon-chevron-right" aria-hidden="true"></span>
        </a>
        <div class="portal-sidebar-actions">
            <a href="{{ route('home') }}"><span class="icon icon-external-link" aria-hidden="true"></span>Voir le site</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><span class="icon icon-log-out" aria-hidden="true"></span>Déconnexion</button>
            </form>
        </div>
    </div>
</div>
