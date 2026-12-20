<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#033f3a">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $metaTitle = trim($title ?? 'Réussir TCF-TEF Canada');
        $metaDescription = trim($__env->yieldContent('description'))
            ?: 'Préparez le TCF Canada et le TEF Canada avec des sujets récents, des tests et des formations.';
        $metaImage = asset('media/og-reussir-tcf-tef-canada.png');
        $metaUrl = url()->current();
        $fullTitle = $metaTitle.' | Réussir TCF-TEF Canada';
    @endphp
    <meta name="description" content="{{ $metaDescription }}">
    <title>{{ $fullTitle }}</title>
    <link rel="canonical" href="{{ $metaUrl }}">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Réussir TCF-TEF Canada">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $metaUrl }}">
    <meta property="og:image" content="{{ $metaImage }}">
    <meta property="og:image:secure_url" content="{{ $metaImage }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Réussir TCF-TEF Canada — préparation au TCF Canada et au TEF Canada">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $metaImage }}">
    @if (! empty($visitorPageviewId))
        <meta name="visitor-pageview-id" content="{{ $visitorPageviewId }}">
        <meta name="analytics-duration-url" content="{{ route('analytics.duration') }}">
    @endif
    <link rel="icon" href="{{ asset('media/favicon.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site-ui @yield('body-class')">
    <a class="skip-link" href="#content">Aller au contenu</a>
    @hasSection('compact-label')
        @include('partials.compact-header')
    @else
        @include('partials.header')
    @endif
    @if (session('status'))
        <div class="container">
            <p class="flash flash-success" role="status">{{ session('status') }}</p>
        </div>
    @endif
    @if ($errors->any() && ! request()->routeIs('login', 'registration', 'forfait'))
        <div class="container">
            <p class="flash flash-error" role="alert">{{ $errors->first() }}</p>
        </div>
    @endif
    <main id="content" tabindex="-1">
        @yield('content')
    </main>
    @hasSection('compact-label')
        @include('partials.compact-footer')
    @else
        @include('partials.footer')
    @endif
</body>
</html>
