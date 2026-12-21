@extends('layouts.site')

@section('body-class', 'figma-public-page')

@php
    $formation = config('content.formation');
    $steps = ['Découvrir l’examen', 'Faire le point', 'Connaître les épreuves', 'Maîtriser l’expression', 'S’entraîner', 'Se mettre en situation', 'Gérer son temps', 'Passer un examen blanc'];
@endphp

@section('content')
    <section class="figma-public-intro">
        <div class="container figma-split-intro">
            <div>
                @include('partials.figma-page-trail', ['label' => 'Formation TCF Canada'])
                <h1>Formation TCF Canada</h1>
                <p>{{ $formation['intro'] }}</p>
                <div class="design-actions">
                    <a class="design-button" href="#forfaits-comparaison">Voir les forfaits</a>
                    <a class="design-button is-outline" href="{{ route('page', 'consultation-tcf-canada') }}">Réserver une consultation</a>
                </div>
            </div>
            <img src="{{ asset('media/design/figma-course.webp') }}" alt="Cours de français en groupe" width="1024" height="936" fetchpriority="high">
        </div>
    </section>
    <section class="design-section design-tinted">
        <div class="container figma-objective"><h2>Objectif de la formation</h2><div>
            @foreach ($formation['objectif'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
        </div></div>
    </section>
    <section class="design-section">
        <div class="container">
            <h2>Le programme</h2>
            <p class="design-lead">Huit étapes, adaptées à votre niveau de départ.</p>
            <ol class="figma-step-grid figma-training-steps">
                @foreach ($formation['programme'] as $item)
                    <li><span aria-hidden="true">{{ $loop->iteration }}</span><h3>{{ $steps[$loop->index] }}</h3><p>{{ $item }}</p></li>
                @endforeach
            </ol>
        </div>
    </section>
    <section class="design-section design-tinted">
        <div class="container figma-training-details">
            @foreach (['deroulement' => 'Pendant la formation', 'profils' => 'Profils concernés', 'prerequis' => 'Prérequis'] as $key => $heading)
                <article><h3>{{ $heading }}</h3>@foreach ($formation[$key] as $paragraph)<p>{{ $paragraph }}</p>@endforeach</article>
            @endforeach
        </div>
    </section>
    <section class="design-section">
        <div class="container">
            <h2>Les quatre épreuves</h2>
            <p class="design-lead">Choisissez une épreuve pour voir son format et commencer à vous entraîner.</p>
            @include('partials.figma-exam-types')
        </div>
    </section>
    @include('partials.figma-plan-tabs', ['defaultGroup' => 'formations', 'tinted' => true])
    @include('partials.figma-public-cta')
@endsection
