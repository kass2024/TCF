@extends('layouts.site')

@section('content')
    @include('partials.banner')
    <section class="section">
        <div class="container article-body">
            <p>Les comptes utilisateurs seront activés à la mise en service. Le simulateur et les sujets d’entraînement sont accessibles dans cet aperçu.</p>
            <div class="button-row section-action">
                <a class="button" href="{{ route('simulator') }}">Essayer le simulateur</a>
                <a class="button button-outline" href="{{ route('page', 'page-formation') }}#formations">Voir les forfaits</a>
            </div>
        </div>
    </section>
@endsection
