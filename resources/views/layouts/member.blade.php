<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if (! empty($visitorPageviewId))
        <meta name="visitor-pageview-id" content="{{ $visitorPageviewId }}">
        <meta name="analytics-duration-url" content="{{ route('analytics.duration') }}">
    @endif
    <title>{{ $title }} | Mon espace TCF Canada</title>
    <link rel="icon" href="{{ asset('media/favicon.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="member-body">
    @php
        $memberName = auth()->user()->name;
        $memberInitial = mb_strtoupper(mb_substr(trim($memberName), 0, 1));
        $memberPlan = $enrollment?->plan;
        $memberExpiry = $enrollment?->expires_at;
        $memberDays = $memberExpiry ? max(0, (int) ceil(now()->diffInDays($memberExpiry, false))) : null;
    @endphp
    <a class="skip-link" href="#member-content">Aller au contenu</a>
    <div class="member-shell figma-member portal-shell">
        <aside class="portal-sidebar" aria-label="Menu de l’espace candidat">
            @include('member.sidebar', ['drawer' => false])
        </aside>

        <div class="member-workspace portal-workspace">
            <header class="portal-topbar">
                <div class="portal-topbar-start">
                    <button class="portal-menu-button" type="button" data-portal-menu aria-controls="portal-drawer" aria-expanded="false" aria-label="Ouvrir le menu">
                        <span class="icon icon-menu" aria-hidden="true"></span>
                    </button>
                    <div class="portal-location">
                        <a href="{{ route('dashboard') }}">Mon espace</a>
                        <span class="icon icon-chevron-right" aria-hidden="true"></span>
                        <span class="portal-location-page">{{ $title }}</span>
                    </div>
                </div>
                <div class="portal-topbar-end">
                    <a class="portal-compact-plan" href="{{ route('member.plans') }}">
                        <span class="icon icon-layers" aria-hidden="true"></span>
                        <span>{{ $memberPlan?->name ?? 'Voir les forfaits' }}</span>
                    </a>
                    <a class="portal-profile" href="{{ route('member.account') }}" aria-label="Mon compte de {{ $memberName }}">
                        <span class="portal-avatar" aria-hidden="true">
                            @if (auth()->user()->avatarUrl())
                                <img src="{{ auth()->user()->avatarUrl() }}" alt="">
                            @else
                                {{ $memberInitial }}
                            @endif
                        </span>
                        <span class="portal-profile-copy" aria-hidden="true"><strong>{{ $memberName }}</strong><small>Mon compte</small></span>
                    </a>
                </div>
            </header>
            <main class="member-main portal-main" id="member-content" tabindex="-1">
                @if (session('status'))<p class="flash flash-success" role="status">{{ session('status') }}</p>@endif
                @if ($errors->any())<p class="flash flash-error" role="alert">{{ $errors->first() }}</p>@endif
                @yield('content')
            </main>
        </div>
    </div>

    <dialog class="portal-drawer" id="portal-drawer" aria-label="Menu de l’espace candidat" data-portal-drawer>
        @include('member.sidebar', ['drawer' => true])
    </dialog>
    @include('partials.assistant-chat')
</body>
</html>
