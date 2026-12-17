@extends('layouts.site')

@section('content')
    @include('partials.banner', ['intro' => 'Préparez les quatre épreuves du TCF Canada avec des exercices, des corrections et un suivi à distance.'])
    <section class="section">
        <div class="container split-section">
            <div>
                <h2>Programme de la formation</h2>
                <p>La formation associe des séances d’expression écrite et orale à des exercices adaptés à votre niveau. Les forfaits Premium et Platinum comprennent aussi les tests de compréhension.</p>
                <h3>Pendant la formation</h3>
                <p>Suivez les séances en ligne et travaillez sur des sujets de type examen. Les corrections vous aident à revoir la structure, le vocabulaire et la clarté de vos réponses.</p>
                <a class="button" href="#formations">Voir les forfaits</a>
            </div>
            <img class="editorial-image" src="{{ asset('media/nabil-mroussi.jpg') }}" alt="Nabil Mroussi" width="1024" height="652">
        </div>
    </section>
    <section class="section section-tinted"><div class="container">@include('partials.skills')</div></section>
    @foreach (config('tcf.groups') as $groupId => $group)
        @include('partials.plans', ['groupId' => $groupId, 'group' => $group])
    @endforeach
@endsection
