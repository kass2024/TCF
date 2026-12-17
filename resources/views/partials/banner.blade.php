<section class="inner-banner">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane">
            <a href="{{ route('home') }}">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">{{ $title }}</span>
        </nav>
        <h1>{{ $title }}</h1>
        @isset($intro)<p>{{ $intro }}</p>@endisset
    </div>
</section>
