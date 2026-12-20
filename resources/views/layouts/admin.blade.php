<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | Administration Réussir TCF-TEF Canada</title>
    <link rel="icon" href="{{ asset('media/favicon.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    <a class="skip-link" href="#admin-content">Aller au contenu</a>
    @hasSection('sign-in')
        <main class="adm-auth" id="admin-content" tabindex="-1">
            @yield('sign-in')
        </main>
    @else
        <div class="adm-shell" data-adm-shell>
            <aside class="adm-sidebar" id="adm-sidebar" aria-label="Menu d’administration">
                <div class="adm-sidebar-head">
                    <a class="adm-logo" href="{{ route('admin.dashboard') }}" aria-label="Tableau de bord">
                        <img src="{{ asset('media/design/figma-logo.webp') }}" alt="Réussir TCF-TEF Canada" width="520" height="164">
                    </a>
                    <button class="adm-icon-btn adm-sidebar-close" type="button" aria-label="Fermer le menu" data-adm-close>
                        <span class="icon icon-x" aria-hidden="true"></span>
                    </button>
                </div>

                @include('admin.nav')

                <div class="adm-sidebar-foot">
                    <div class="adm-user">
                        <span class="adm-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="adm-user-text">
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>{{ auth()->user()->email }}</small>
                        </span>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="adm-logout" type="submit"><span class="icon icon-log-out" aria-hidden="true"></span>Déconnexion</button>
                    </form>
                </div>
            </aside>
            <div class="adm-backdrop" data-adm-close hidden></div>

            <div class="adm-workspace">
                <header class="adm-topbar">
                    <button class="adm-icon-btn adm-menu-btn" type="button" aria-label="Ouvrir le menu" aria-controls="adm-sidebar" aria-expanded="false" data-adm-open>
                        <span class="icon icon-menu" aria-hidden="true"></span>
                    </button>

                    <nav class="adm-crumbs" aria-label="Fil d’Ariane">
                        <a href="{{ route('admin.dashboard') }}">Administration</a>
                        <span class="icon icon-chevron-right" aria-hidden="true"></span>
                        <span aria-current="page">{{ $title }}</span>
                    </nav>

                    <div class="adm-global-search" data-global-search data-endpoint="{{ route('admin.search') }}">
                        <span class="icon icon-search" aria-hidden="true"></span>
                        <input type="search" placeholder="Rechercher un client, un paiement, une série…" aria-label="Recherche globale" autocomplete="off" data-global-input>
                        <kbd>Ctrl K</kbd>
                        <div class="adm-search-panel" role="listbox" hidden data-global-results></div>
                    </div>

                    <div class="adm-top-actions">
                        <a class="adm-icon-btn" href="{{ route('home') }}" target="_blank" rel="noopener" title="Voir le site" aria-label="Voir le site">
                            <span class="icon icon-external-link" aria-hidden="true"></span>
                        </a>
                        <a class="adm-top-user" href="{{ route('admin.settings') }}">
                            <span class="adm-avatar adm-avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <span>{{ auth()->user()->name }}</span>
                        </a>
                    </div>
                </header>

                <main class="adm-main" id="admin-content" tabindex="-1">
                    @if (session('status'))
                        <div class="adm-toast adm-toast-success" role="status" data-toast>
                            <span class="icon icon-circle-check" aria-hidden="true"></span>
                            <span>{{ session('status') }}</span>
                            <button type="button" aria-label="Fermer" data-toast-close><span class="icon icon-x" aria-hidden="true"></span></button>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="adm-toast adm-toast-error" role="alert" data-toast>
                            <span class="icon icon-circle-alert" aria-hidden="true"></span>
                            <span>{{ $errors->first() }}</span>
                            <button type="button" aria-label="Fermer" data-toast-close><span class="icon icon-x" aria-hidden="true"></span></button>
                        </div>
                    @endif
                    @yield('content')
                </main>
            </div>
        </div>

        <div class="adm-lightbox" data-lightbox hidden role="dialog" aria-modal="true" aria-label="Aperçu de l’image">
            <div class="adm-lightbox-bar">
                <p data-lightbox-caption></p>
                <div class="adm-lightbox-tools">
                    <a class="adm-icon-btn" href="#" target="_blank" rel="noopener" aria-label="Ouvrir l’original" data-lightbox-open><span class="icon icon-external-link" aria-hidden="true"></span></a>
                    <button class="adm-icon-btn" type="button" aria-label="Fermer" data-lightbox-close><span class="icon icon-x" aria-hidden="true"></span></button>
                </div>
            </div>
            <button class="adm-lightbox-nav is-prev" type="button" aria-label="Image précédente" data-lightbox-prev><span class="icon icon-chevron-left" aria-hidden="true"></span></button>
            <figure class="adm-lightbox-stage"><img alt="" data-lightbox-img></figure>
            <button class="adm-lightbox-nav is-next" type="button" aria-label="Image suivante" data-lightbox-next><span class="icon icon-chevron-right" aria-hidden="true"></span></button>
            <p class="adm-lightbox-count" data-lightbox-count></p>
        </div>
    @endif
</body>
</html>
