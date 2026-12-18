<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | Administration TCF Canada</title>
    <link rel="icon" href="{{ asset('media/logo-tcf-green.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    <a class="skip-link" href="#admin-content">Aller au contenu</a>
    @hasSection('sign-in')
        <main class="admin-sign-in" id="admin-content" tabindex="-1">
            @yield('sign-in')
        </main>
    @else
        <div class="admin-shell">
            <aside class="admin-sidebar">
                <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                    <span class="admin-brand-icon icon icon-shield-check" aria-hidden="true"></span>
                    <span><strong>Réussir TCF Canada</strong><small>Administration</small></span>
                </a>
                @include('admin.nav')
                <form method="POST" action="{{ route('admin.logout') }}" class="admin-sign-out">
                    @csrf
                    <button type="submit"><span class="icon icon-log-out" aria-hidden="true"></span>Déconnexion</button>
                </form>
            </aside>
            <div class="admin-workspace">
                <header class="admin-topbar">
                    <details class="admin-mobile-menu">
                        <summary><span class="icon icon-menu" aria-hidden="true"></span>Menu</summary>
                        <div class="admin-mobile-panel">
                            @include('admin.nav')
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button class="button button-outline" type="submit">Déconnexion</button>
                            </form>
                        </div>
                    </details>
                    <span class="admin-topbar-location">Administration<span aria-hidden="true"> / </span>{{ $title }}</span>
                    <span class="admin-topbar-account">
                        <span class="icon icon-user-round" aria-hidden="true"></span>
                        <span>{{ auth()->user()->name }}</span>
                    </span>
                </header>
                <main class="admin-main" id="admin-content" tabindex="-1">
                    @if (session('status'))
                        <p class="flash flash-success" role="status">{{ session('status') }}</p>
                    @endif
                    @if ($errors->any())
                        <p class="flash flash-error" role="alert">{{ $errors->first() }}</p>
                    @endif
                    @yield('content')
                </main>
            </div>
        </div>
    @endif
</body>
</html>
