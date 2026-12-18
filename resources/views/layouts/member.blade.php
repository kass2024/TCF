<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | Mon espace TCF Canada</title>
    <link rel="icon" href="{{ asset('media/favicon.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="member-body">
    <a class="skip-link" href="#member-content">Aller au contenu</a>
    <div class="member-shell">
        <aside class="member-sidebar" aria-label="Espace candidat">
            <a class="member-brand" href="{{ route('dashboard') }}">
                <img src="{{ asset('media/logo-reussir-white.png') }}" alt="Réussir TCF-TEF Canada" width="900" height="300">
            </a>
            @include('member.nav')
            <div class="member-sidebar-foot">
                @if ($enrollment)
                    <a class="member-sidebar-plan" href="{{ route('member.plans') }}">
                        <span class="icon icon-badge-check" aria-hidden="true"></span>
                        <span><small>Forfait actif</small><strong>{{ $enrollment->plan->name }}</strong></span>
                    </a>
                @endif
                <a class="member-exit" href="{{ route('home') }}"><span class="icon icon-arrow-up-right" aria-hidden="true"></span>Voir le site</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="member-exit" type="submit"><span class="icon icon-log-out" aria-hidden="true"></span>Déconnexion</button>
                </form>
            </div>
        </aside>
        <div class="member-workspace">
            <header class="member-topbar">
                <div class="member-location">
                    <details class="member-mobile-menu">
                        <summary><span class="icon icon-menu" aria-hidden="true"></span>Menu</summary>
                        <div class="member-mobile-panel">
                            @include('member.nav')
                            <a class="member-exit" href="{{ route('home') }}"><span class="icon icon-arrow-up-right" aria-hidden="true"></span>Voir le site</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="member-exit" type="submit"><span class="icon icon-log-out" aria-hidden="true"></span>Déconnexion</button>
                            </form>
                        </div>
                    </details>
                    <span class="member-crumb">Mon espace <span aria-hidden="true">/</span> <strong>{{ $title }}</strong></span>
                </div>
                <span class="member-identity"><span class="icon icon-user-round" aria-hidden="true"></span><strong>{{ auth()->user()->name }}</strong></span>
            </header>
            <main class="member-main" id="member-content" tabindex="-1">
                @if (session('status'))<p class="flash flash-success" role="status">{{ session('status') }}</p>@endif
                @if ($errors->any())<p class="flash flash-error" role="alert">{{ $errors->first() }}</p>@endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
