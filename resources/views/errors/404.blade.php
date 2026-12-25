@extends('layouts.site', ['title' => 'Page introuvable'])

@section('robots', 'noindex, nofollow')

@section('content')
    <section class="section centered">
        <div class="container">
            <h1>Page introuvable</h1>
            <p>Retrouvez les sujets, les formations et les tests depuis la page d’accueil.</p>
            <div class="section-action"><a class="button" href="{{ route('home') }}">Revenir à l’accueil</a></div>
        </div>
    </section>
@endsection
