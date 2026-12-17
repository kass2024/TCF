<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#04241a">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', 'Préparez les quatre épreuves du TCF Canada avec des sujets récents, des tests et des formations.')">
    <title>{{ $title }} | Réussir TCF Canada</title>
    <link rel="icon" href="{{ asset('media/logo-tcf-green.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body-class')">
    <a class="skip-link" href="#content">Aller au contenu</a>
    @include('partials.header')
    @if (session('status'))
        <div class="container">
            <p class="flash flash-success" role="status">{{ session('status') }}</p>
        </div>
    @endif
    @if ($errors->any() && ! request()->routeIs('login', 'registration'))
        <div class="container">
            <p class="flash flash-error" role="alert">{{ $errors->first() }}</p>
        </div>
    @endif
    <main id="content" tabindex="-1">
        @yield('content')
    </main>
    @include('partials.footer')
</body>
</html>
