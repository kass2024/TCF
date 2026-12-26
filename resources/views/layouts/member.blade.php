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
    <a class="skip-link" href="#member-content">Aller au contenu</a>
    <div class="member-shell figma-member">
        <header class="figma-member-header">
            <div class="container figma-member-bar">
                <a class="figma-member-logo" href="{{ route('dashboard') }}"><img src="{{ asset('media/design/figma-logo.webp') }}" alt="Réussir TCF-TEF Canada" width="158" height="50"></a>
                @include('member.nav')
                <div class="figma-member-account">
                    @if ($enrollment)
                        @php($remainingDays = $enrollment->expires_at ? max(0, (int) ceil(now()->diffInDays($enrollment->expires_at, false))) : null)
                        <a class="figma-member-plan-label" href="{{ route('member.plans') }}">{{ $enrollment->plan->name }}@if ($remainingDays !== null), encore {{ number_format($remainingDays, 0, ',', ' ') }} {{ $remainingDays > 1 ? 'jours' : 'jour' }}@endif</a>
                    @endif
                    <details class="figma-member-menu">
                        <summary aria-label="Menu de votre compte"><span aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span></summary>
                        <div class="figma-member-menu-panel">
                            <strong>{{ auth()->user()->name }}</strong>
                            <a href="{{ route('member.profile') }}">Profil TCF</a>
                            <a href="{{ route('member.lessons') }}">Mes cours</a>
                            <a href="{{ route('member.plans') }}">Mon forfait</a>
                            <a href="{{ route('member.billing') }}">Facturation et paiements</a>
                            <a href="{{ route('member.referrals') }}">Parrainage</a>
                            <a href="{{ route('home') }}">Voir le site</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit">Déconnexion</button>
                            </form>
                        </div>
                    </details>
                </div>
            </div>
        </header>
        <div class="member-workspace">
            <main class="member-main" id="member-content" tabindex="-1">
                @if (session('status'))<p class="flash flash-success" role="status">{{ session('status') }}</p>@endif
                @if ($errors->any())<p class="flash flash-error" role="alert">{{ $errors->first() }}</p>@endif
                @yield('content')
            </main>
        </div>
    </div>
    @include('partials.assistant-chat')
</body>
</html>
