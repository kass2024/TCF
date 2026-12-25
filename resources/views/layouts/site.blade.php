<!doctype html>
<html lang="fr-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#033f3a">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $seo = \App\Support\Seo::forRequest(request(), $title ?? null);
        $metaDescription = trim($__env->yieldContent('description')) ?: $seo['description'];
        $metaImage = $seo['image'];
        $metaUrl = $seo['canonical'];
        $fullTitle = $seo['title'];
        $metaRobots = trim($__env->yieldContent('robots')) ?: $seo['robots'];
        $imageExtension = strtolower(pathinfo((string) parse_url($metaImage, PHP_URL_PATH), PATHINFO_EXTENSION));
        $imageType = match ($imageExtension) {
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };
    @endphp
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $metaRobots }}">
    <meta name="author" content="Réussir TCF-TEF Canada">
    <link rel="canonical" href="{{ $metaUrl }}">
    <link rel="alternate" hreflang="fr-CA" href="{{ $metaUrl }}">
    <link rel="alternate" hreflang="x-default" href="{{ $metaUrl }}">
    <link rel="sitemap" type="application/xml" title="Plan du site" href="{{ url('/sitemap.xml') }}">
    <link rel="alternate" type="text/markdown" title="Résumé pour moteurs IA" href="{{ url('/llms.txt') }}">
    @if (! empty(config('seo.verification.google')))
        <meta name="google-site-verification" content="{{ config('seo.verification.google') }}">
    @endif
    @if (! empty(config('seo.verification.bing')))
        <meta name="msvalidate.01" content="{{ config('seo.verification.bing') }}">
    @endif
    @if (! empty(config('seo.verification.yandex')))
        <meta name="yandex-verification" content="{{ config('seo.verification.yandex') }}">
    @endif
    <meta property="og:locale" content="{{ config('seo.locale', 'fr_CA') }}">
    <meta property="og:type" content="{{ $seo['type'] }}">
    <meta property="og:site_name" content="{{ config('seo.site_name') }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $metaUrl }}">
    <meta property="og:image" content="{{ $metaImage }}">
    <meta property="og:image:secure_url" content="{{ $metaImage }}">
    <meta property="og:image:type" content="{{ $imageType }}">
    <meta property="og:image:width" content="{{ $seo['image_width'] }}">
    <meta property="og:image:height" content="{{ $seo['image_height'] }}">
    <meta property="og:image:alt" content="{{ $seo['image_alt'] }}">
    @if (! empty($seo['published_time']))
        <meta property="article:published_time" content="{{ $seo['published_time'] }}">
        <meta property="article:modified_time" content="{{ $seo['published_time'] }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $metaImage }}">
    @if (! empty(config('seo.twitter_handle')))
        <meta name="twitter:site" content="{{ config('seo.twitter_handle') }}">
    @endif
    @if (! empty($visitorPageviewId))
        <meta name="visitor-pageview-id" content="{{ $visitorPageviewId }}">
        <meta name="analytics-duration-url" content="{{ route('analytics.duration') }}">
    @endif
    <link rel="icon" href="{{ asset('media/favicon.png') }}" type="image/png">
    <script type="application/ld+json">{!! json_encode($seo['schema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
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
    @include('partials.assistant-chat')
</body>
</html>
