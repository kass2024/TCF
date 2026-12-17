@extends('layouts.site')

@section('content')
    @include('partials.banner')
    <section class="section">
        <div class="container article-body">
            <p>Les sujets d’origine de ce mois restent à importer. Vous pouvez réviser le format des tâches ci-dessous dans l’aperçu local.</p>
            @foreach ($guide['tips'] as [$heading, $text])
                <h2>{{ $heading }}</h2>
                <p>{{ $text }}</p>
            @endforeach
            <div class="button-row section-action">
                <a class="button" href="{{ route('page', [$month['archive'], 'annee' => $month['year']]) }}">Retour aux sujets de {{ $month['year'] }}</a>
                <a class="button button-outline" href="{{ route('simulator') }}">Essayer le simulateur</a>
            </div>
        </div>
    </section>
@endsection
