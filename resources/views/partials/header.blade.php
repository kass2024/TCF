@php
    $portalLinks = [
        ['graduation-cap', 'Formations', route('page', 'page-formation')],
        ['credit-card', 'Tarifs', route('home').'#formations'],
        ['headset', 'Consultation', route('page', 'consultation-tcf-canada')],
        ['rss', 'Blog', route('page', 'blog')],
        ['plane', 'Cabinet d’immigration', route('page', 'consultation-tcf-canada')],
    ];
@endphp
<div class="topbar">
    <div class="container topbar-inner">
        <p><span class="icon icon-badge-check" aria-hidden="true"></span> Plateforme de préparation au TCF Canada</p>
        <nav class="topbar-menu" aria-label="Services">
            @foreach ($portalLinks as [$icon, $label, $url])
                <a href="{{ $url }}"><span class="icon icon-{{ $icon }}" aria-hidden="true"></span>{{ $label }}</a>
            @endforeach
        </nav>
        <nav class="topbar-social" aria-label="Réseaux et contact">
            <a href="https://www.youtube.com/channel/UCtuW2wwSbIPD4dbiS7IkaKg" target="_blank" rel="noopener" aria-label="YouTube"><span class="icon icon-youtube" aria-hidden="true"></span></a>
            <a href="https://wa.me/+212647908046" target="_blank" rel="noopener" aria-label="WhatsApp"><span class="icon icon-message-circle" aria-hidden="true"></span></a>
            <a href="{{ route('page', 'contactez-nous') }}#coordonnees" aria-label="Nous contacter"><span class="icon icon-mail" aria-hidden="true"></span></a>
        </nav>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Réussir TCF Canada, accueil">
            <img src="{{ asset('media/logo-tcf-green.png') }}" alt="" width="74" height="48">
            <span class="brand-word"><strong>Réussir</strong><span>TCF Canada</span></span>
        </a>
        <nav class="site-nav" aria-label="Navigation principale" x-data="navigation" x-bind:class="navClass">
            <button class="menu-button" type="button" aria-controls="main-menu" x-bind:aria-expanded="isOpen" x-on:click="toggle" aria-label="Menu">
                <span class="icon icon-menu" aria-hidden="true"></span>
            </button>
            <div class="main-menu" id="main-menu" x-on:keydown.escape="close">
                @foreach (config('tcf.skills') as $skill)
                    @isset($skill['method'])
                        <details class="nav-dropdown">
                            <summary>
                                <span class="icon icon-{{ $skill['icon'] === 'mic' ? 'users-round' : 'pen-line' }}" aria-hidden="true"></span>
                                {{ $skill['title'] }}
                                <span class="icon icon-chevron-down nav-chevron" aria-hidden="true"></span>
                            </summary>
                            <div class="dropdown-panel">
                                <a href="{{ route('page', $skill['path']) }}">Sujets récents</a>
                                <a href="{{ route('page', $skill['method']) }}">Méthodologie</a>
                            </div>
                        </details>
                    @else
                        <a href="{{ route('page', $skill['path']) }}" @if(request()->is($skill['path'])) aria-current="page" @endif><span class="icon icon-{{ $skill['icon'] }}" aria-hidden="true"></span>{{ $skill['title'] }}</a>
                    @endisset
                @endforeach
                <div class="nav-account">
                    @auth
                        <a href="{{ route('dashboard') }}"><span class="icon icon-user-round" aria-hidden="true"></span>Mon espace</a>
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}"><span class="icon icon-badge-check" aria-hidden="true"></span>Admin</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-logout"><span class="icon icon-arrow-right" aria-hidden="true"></span>Déconnexion</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}"><span class="icon icon-log-in" aria-hidden="true"></span>Se connecter</a>
                        <span class="nav-separator" aria-hidden="true"></span>
                        <a href="{{ route('registration') }}"><span class="icon icon-user-round-plus" aria-hidden="true"></span>S’inscrire</a>
                    @endauth
                </div>
                <div class="nav-mobile-services">
                    @foreach (array_slice($portalLinks, 0, 4) as [$icon, $label, $url])
                        <a href="{{ $url }}"><span class="icon icon-{{ $icon }}" aria-hidden="true"></span>{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('page', 'contactez-nous') }}"><span class="icon icon-message-circle" aria-hidden="true"></span>Contact</a>
                </div>
            </div>
        </nav>
    </div>
</header>
