@php
    $skills = config('tcf.skills');
    $skillMeta = [
        'lecture' => '39 questions · 60 min',
        'ecoute' => '39 questions · 35 min',
        'ecriture' => '3 tâches · 60 min',
        'oral' => '3 tâches · 12 min',
    ];
    $menuLabels = [
        'lecture' => 'Compréhension écrite',
        'ecoute' => 'Compréhension Orale',
        'ecriture' => 'Expression écrite',
        'oral' => 'Expression Orale',
    ];
    $primaryLinks = [
        ['graduation-cap', 'Formations', route('page', 'page-formation'), 'page-formation'],
        ['credit-card', 'Tarifs', route('home', ['vue' => 'tarifs']), null],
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
@endphp

<header class="site-header design-header" data-site-header>
    <div class="container header-bar">
        <a class="brand" href="{{ route('home') }}" aria-label="Réussir TCF Canada, accueil">
            <img class="brand-logo" src="{{ asset('media/design/figma-logo.webp') }}" alt="Réussir TCF-TEF Canada" width="520" height="164">
        </a>

        <nav class="design-primary" aria-label="Navigation principale">
            <ul>
                <li class="nav-item">
                    <button type="button" class="design-nav-link" aria-expanded="false" aria-controls="design-exam-menu" data-nav-trigger>
                        Épreuves <span class="icon icon-chevron-down" aria-hidden="true"></span>
                    </button>
                    <div class="nav-panel design-dropdown" id="design-exam-menu" data-nav-panel>
                        @foreach ($skills as $key => $skill)
                            <div class="design-dropdown-group">
                                <a class="design-dropdown-title" href="{{ route('page', $skill['path']) }}" @if(request()->is($skill['path'])) aria-current="page" @endif>
                                    <span class="icon icon-{{ $skill['icon'] }}" aria-hidden="true"></span>{{ $skill['title'] }}
                                </a>
                                @isset($skill['method'])
                                    <div class="design-dropdown-links">
                                        <a href="{{ route('page', $skill['method']) }}">Méthodologie</a>
                                        @if ($key === 'ecriture')
                                            <a href="{{ route('page', 'correction-des-sujets-dexpression-ecrite-v-pro') }}">Corrections</a>
                                        @else
                                            <a href="{{ route('page', 'correction-des-sujets-dexpression-orale-v-pro') }}">Correction · tâche 2</a>
                                            <a href="{{ route('page', 'correction-des-sujets-dexpression-orale-v-pro') }}#tache3">Correction · tâche 3</a>
                                        @endif
                                    </div>
                                @endisset
                            </div>
                        @endforeach
                    </div>
                </li>
                @foreach ($primaryLinks as [$icon, $label, $url, $slug])
                    <li><a class="design-nav-link" href="{{ $url }}" @if($slug && request()->is($slug)) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="design-header-account">
            @auth
                <a class="design-nav-link" href="{{ route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'dashboard') }}">{{ auth()->user()->isAdmin() ? 'Administration' : 'Mon espace' }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="design-button is-outline" type="submit">Déconnexion</button>
                </form>
            @else
                <a class="design-nav-link" href="{{ route('login') }}">Se connecter</a>
                <a class="design-button" href="{{ route('registration') }}">S’inscrire</a>
            @endauth
        </div>
        <button class="burger design-burger" type="button" aria-expanded="false" aria-controls="mobile-menu" aria-label="Ouvrir le menu" data-drawer-open>
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

{{-- Mobile / tablet drawer --}}
<div class="drawer-backdrop" data-drawer-backdrop hidden></div>
<aside class="drawer" id="mobile-menu" aria-label="Menu" data-drawer hidden>
    <div class="drawer-head">
        <a class="brand" href="{{ route('home') }}" aria-label="Réussir TCF Canada, accueil">
            <img class="brand-logo" src="{{ asset('media/design/figma-logo.webp') }}" alt="Réussir TCF-TEF Canada" width="520" height="164">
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
                            <span class="mega-icon icon icon-{{ $key === 'oral' ? 'users-round' : $skill['icon'] }}" aria-hidden="true"></span>
                            <span><strong>{{ $menuLabels[$key] ?? $skill['title'] }}</strong><small>{{ $skillMeta[$key] ?? '' }}</small></span>
                        </a>
                        @isset($skill['method'])
                            <div class="drawer-sublinks">
                                <a href="{{ route('page', $skill['method']) }}">Méthodologie</a>
                                <a href="{{ route('page', $skill['path']) }}">Sujets d’actualité</a>
                                @if ($key === 'ecriture')
                                    <a href="{{ route('page', 'correction-des-sujets-dexpression-ecrite-v-pro') }}">Correction des sujets d’expression écrite</a>
                                @else
                                    <a href="{{ route('page', 'correction-des-sujets-dexpression-orale-v-pro') }}">Correction des sujets · Tâche 2</a>
                                    <a href="{{ route('page', 'correction-des-sujets-dexpression-orale-v-pro') }}#tache3">Correction des sujets · Tâche 3</a>
                                @endif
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
