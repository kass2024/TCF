@php
    $skills = config('tcf.skills');
    $skillMeta = [
        'lecture' => '39 questions · 60 min',
        'ecoute' => '39 questions · 35 min',
        'ecriture' => '3 tâches · 60 min',
        'oral' => '3 tâches · 12 min',
    ];
    $primaryLinks = [
        ['graduation-cap', 'Formations', route('page', 'page-formation'), 'page-formation'],
        ['credit-card', 'Tarifs', route('home').'#tarifs', null],
        ['headset', 'Consultation', route('page', 'consultation-tcf-canada'), 'consultation-tcf-canada'],
        ['rss', 'Blog', route('page', 'blog'), 'blog'],
    ];
    $resourceLinks = [
        ['map-pin', 'Centres d’examen', 'Trouver un centre agréé', route('page', 'centres-dexamen')],
        ['layers', 'Packs Nabil', 'Comprendre nos formules', route('page', 'a-propos-packs-nabil')],
        ['circle-help', 'FAQ', 'Questions fréquentes', route('page', 'faq')],
        ['plane', 'Cabinet d’immigration', 'Accompagnement Canada', route('page', 'consultation-tcf-canada')],
        ['message-circle', 'Contact', 'Écrivez-nous', route('page', 'contactez-nous')],
    ];
    $whatsapp = 'https://wa.me/'.preg_replace('/\D/', '', config('tcf.phone'));
    $isSkillPage = collect($skills)->contains(fn ($s) => request()->is($s['path']) || (isset($s['method']) && request()->is($s['method'])));
@endphp

<div class="utility-bar">
    <div class="container utility-inner">
        <p class="utility-tagline"><span class="icon icon-badge-check" aria-hidden="true"></span>Plateforme de préparation au TCF Canada</p>
        <ul class="utility-contact">
            <li><a href="{{ $whatsapp }}" target="_blank" rel="noopener"><span class="icon icon-phone" aria-hidden="true"></span>{{ config('tcf.phone') }}</a></li>
            <li><a href="mailto:{{ config('tcf.email') }}"><span class="icon icon-mail" aria-hidden="true"></span>{{ config('tcf.email') }}</a></li>
        </ul>
        <div class="utility-end">
            <a class="utility-link" href="{{ route('page', 'consultation-tcf-canada') }}"><span class="icon icon-plane" aria-hidden="true"></span>Cabinet d’immigration</a>
            <nav class="utility-social" aria-label="Réseaux sociaux">
                @include('partials.social-links')
            </nav>
        </div>
    </div>
</div>

<header class="site-header" data-site-header>
    <div class="container header-bar">
        <a class="brand" href="{{ route('home') }}" aria-label="Réussir TCF Canada, accueil">
            <img src="{{ asset('media/logo-tcf-green.png') }}" alt="" width="74" height="48">
            <span class="brand-word"><strong>Réussir</strong><span>TCF Canada</span></span>
        </a>

        <nav class="primary-nav" aria-label="Navigation principale" data-desktop-nav>
            <ul class="nav-list">
                <li class="nav-item nav-item-mega">
                    <button class="nav-trigger @if($isSkillPage) is-current @endif" type="button" aria-expanded="false" aria-controls="mega-epreuves" data-nav-trigger>
                        Épreuves <span class="icon icon-chevron-down" aria-hidden="true"></span>
                    </button>
                    <div class="nav-panel mega-panel" id="mega-epreuves" data-nav-panel>
                        <div class="mega-grid">
                            @foreach ($skills as $key => $skill)
                                <div class="mega-skill">
                                    <a class="mega-skill-head" href="{{ route('page', $skill['path']) }}">
                                        <span class="mega-icon icon icon-{{ $skill['icon'] }}" aria-hidden="true"></span>
                                        <span>
                                            <strong>{{ $skill['title'] }}</strong>
                                            <small>{{ $skillMeta[$key] ?? '' }}</small>
                                        </span>
                                    </a>
                                    <p>{{ $skill['description'] }}</p>
                                    <div class="mega-skill-links">
                                        <a href="{{ route('page', $skill['path']) }}">{{ isset($skill['method']) ? 'Sujets récents' : 'S’entraîner' }} <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                                        @isset($skill['method'])
                                            <a href="{{ route('page', $skill['method']) }}">Méthodologie <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                                        @endisset
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <a class="mega-promo" href="{{ route('simulator') }}">
                            <span class="icon icon-sparkles" aria-hidden="true"></span>
                            <span><strong>Simulateur EE / EO</strong><small>Passez une épreuve dans les conditions réelles et recevez une correction détaillée.</small></span>
                            <span class="icon icon-arrow-right" aria-hidden="true"></span>
                        </a>
                    </div>
                </li>
                @foreach ($primaryLinks as [$icon, $label, $url, $slug])
                    <li class="nav-item">
                        <a class="nav-link" href="{{ $url }}" @if($slug && request()->is($slug)) aria-current="page" @endif>{{ $label }}</a>
                    </li>
                @endforeach
                <li class="nav-item">
                    <button class="nav-trigger" type="button" aria-expanded="false" aria-controls="menu-ressources" data-nav-trigger>
                        Ressources <span class="icon icon-chevron-down" aria-hidden="true"></span>
                    </button>
                    <div class="nav-panel list-panel" id="menu-ressources" data-nav-panel>
                        @foreach ($resourceLinks as [$icon, $label, $hint, $url])
                            <a href="{{ $url }}">
                                <span class="list-icon icon icon-{{ $icon }}" aria-hidden="true"></span>
                                <span><strong>{{ $label }}</strong><small>{{ $hint }}</small></span>
                            </a>
                        @endforeach
                    </div>
                </li>
            </ul>
        </nav>

        <div class="header-actions">
            @auth
                @if (auth()->user()->isAdmin())
                    <a class="btn btn-soft btn-sm" href="{{ route('admin.dashboard') }}"><span class="icon icon-layout-dashboard" aria-hidden="true"></span><span>Administration</span></a>
                @else
                    <a class="btn btn-soft btn-sm" href="{{ route('dashboard') }}"><span class="icon icon-user-round" aria-hidden="true"></span><span>Mon espace</span></a>
                @endif
                <form class="header-logout" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="icon-btn" aria-label="Déconnexion" title="Déconnexion"><span class="icon icon-log-out" aria-hidden="true"></span></button>
                </form>
            @else
                <a class="btn btn-ghost btn-sm header-login" href="{{ route('login') }}">Se connecter</a>
                <a class="btn btn-primary btn-sm" href="{{ route('registration') }}">S’inscrire</a>
            @endauth
            <button class="burger" type="button" aria-expanded="false" aria-controls="mobile-menu" aria-label="Ouvrir le menu" data-drawer-open>
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
    <nav class="exam-nav" aria-label="Accès direct aux épreuves">
        <ul class="container exam-links">
            @foreach ($skills as $key => $skill)
                <li class="nav-item">
                    @isset($skill['method'])
                        <button class="exam-link @if (request()->is($skill['path'], $skill['method'])) is-current @endif" type="button"
                            aria-expanded="false" aria-controls="exam-menu-{{ $key }}" data-nav-trigger>
                            <span class="icon icon-{{ $key === 'oral' ? 'users-round' : $skill['icon'] }}" aria-hidden="true"></span>
                            {{ $skill['title'] }}
                            <span class="icon icon-chevron-down exam-chevron" aria-hidden="true"></span>
                        </button>
                        <div class="nav-panel list-panel exam-panel" id="exam-menu-{{ $key }}" data-nav-panel>
                            <a href="{{ route('page', $skill['path']) }}"><strong>Sujets récents</strong></a>
                            <a href="{{ route('page', $skill['method']) }}"><strong>Méthodologie</strong></a>
                        </div>
                    @else
                        <a class="exam-link" href="{{ route('page', $skill['path']) }}" @if (request()->is($skill['path'])) aria-current="page" @endif>
                            <span class="icon icon-{{ $skill['icon'] }}" aria-hidden="true"></span>{{ $skill['title'] }}
                        </a>
                    @endisset
                </li>
            @endforeach
            <li class="exam-account">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a class="exam-link" href="{{ route('admin.dashboard') }}"><span class="icon icon-layout-dashboard" aria-hidden="true"></span>Administration</a>
                    @else
                        <a class="exam-link" href="{{ route('dashboard') }}"><span class="icon icon-user-round" aria-hidden="true"></span>Mon espace</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="exam-link" type="submit"><span class="icon icon-log-out" aria-hidden="true"></span>Déconnexion</button>
                    </form>
                @else
                    <a class="exam-link" href="{{ route('login') }}"><span class="icon icon-log-in" aria-hidden="true"></span>Se connecter</a>
                    <a class="exam-link" href="{{ route('registration') }}"><span class="icon icon-user-round-plus" aria-hidden="true"></span>S’inscrire</a>
                @endauth
            </li>
        </ul>
    </nav>
</header>

{{-- Mobile / tablet drawer --}}
<div class="drawer-backdrop" data-drawer-backdrop hidden></div>
<aside class="drawer" id="mobile-menu" aria-label="Menu" data-drawer hidden>
    <div class="drawer-head">
        <a class="brand" href="{{ route('home') }}" aria-label="Réussir TCF Canada, accueil">
            <img src="{{ asset('media/logo-tcf-green.png') }}" alt="" width="62" height="40">
            <span class="brand-word"><strong>Réussir</strong><span>TCF Canada</span></span>
        </a>
        <button class="icon-btn" type="button" aria-label="Fermer le menu" data-drawer-close><span class="icon icon-x" aria-hidden="true"></span></button>
    </div>

    <div class="drawer-body">
        <details class="drawer-group" open>
            <summary>Épreuves <span class="icon icon-chevron-down" aria-hidden="true"></span></summary>
            <div class="drawer-skills">
                @foreach ($skills as $key => $skill)
                    <div class="drawer-skill">
                        <a class="drawer-skill-head" href="{{ route('page', $skill['path']) }}">
                            <span class="mega-icon icon icon-{{ $skill['icon'] }}" aria-hidden="true"></span>
                            <span><strong>{{ $skill['title'] }}</strong><small>{{ $skillMeta[$key] ?? '' }}</small></span>
                        </a>
                        @isset($skill['method'])
                            <div class="drawer-sublinks">
                                <a href="{{ route('page', $skill['path']) }}">Sujets récents</a>
                                <a href="{{ route('page', $skill['method']) }}">Méthodologie</a>
                            </div>
                        @endisset
                    </div>
                @endforeach
            </div>
        </details>

        <nav class="drawer-links" aria-label="Pages">
            @foreach ($primaryLinks as [$icon, $label, $url, $slug])
                <a href="{{ $url }}" @if($slug && request()->is($slug)) aria-current="page" @endif><span class="icon icon-{{ $icon }}" aria-hidden="true"></span>{{ $label }}<span class="icon icon-chevron-right drawer-arrow" aria-hidden="true"></span></a>
            @endforeach
        </nav>

        <details class="drawer-group">
            <summary>Ressources <span class="icon icon-chevron-down" aria-hidden="true"></span></summary>
            <div class="drawer-links drawer-links-plain">
                @foreach ($resourceLinks as [$icon, $label, $hint, $url])
                    <a href="{{ $url }}"><span class="icon icon-{{ $icon }}" aria-hidden="true"></span>{{ $label }}</a>
                @endforeach
            </div>
        </details>
    </div>

    <div class="drawer-foot">
        @auth
            <a class="btn btn-primary" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}">{{ auth()->user()->isAdmin() ? 'Administration' : 'Mon espace' }}</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-soft"><span class="icon icon-log-out" aria-hidden="true"></span>Déconnexion</button>
            </form>
        @else
            <a class="btn btn-primary" href="{{ route('registration') }}">Créer mon compte</a>
            <a class="btn btn-soft" href="{{ route('login') }}">Se connecter</a>
        @endauth
        <div class="drawer-contact">
            <a href="{{ $whatsapp }}" target="_blank" rel="noopener"><span class="icon icon-message-circle" aria-hidden="true"></span>WhatsApp</a>
            <a href="mailto:{{ config('tcf.email') }}"><span class="icon icon-mail" aria-hidden="true"></span>E-mail</a>
        </div>
    </div>
</aside>
