@extends('layouts.site')

@php($formation = config('content.formation'))

@section('content')
    @include('partials.banner', ['intro' => $formation['intro']])
    <section class="section">
        <div class="container split-section">
            <div>
                <h2>Objectif de la formation</h2>
                @foreach ($formation['objectif'] as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
                <a class="button" href="#formations">Voir les forfaits</a>
            </div>
            <img class="editorial-image" src="{{ asset('media/formation-tcf-2026.jpg') }}" alt="Formation TCF Canada" width="1200" height="896">
        </div>
    </section>
    <section class="section section-tinted">
        <div class="container split-section">
            <div class="article-body">
                <h2>Le programme</h2>
                <ul>
                    @foreach ($formation['programme'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="article-body">
                <h2>Pendant la formation</h2>
                @foreach ($formation['deroulement'] as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
        </div>
    </section>
    <section class="section">
        <div class="container split-section">
            <div class="article-body">
                <h2>Profils concernés</h2>
                @foreach ($formation['profils'] as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
            <div class="article-body">
                <h2>Prérequis</h2>
                <ul>
                    @foreach ($formation['prerequis'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
    <section class="section section-tinted"><div class="container">@include('partials.skills')</div></section>
    @php($formationGroup = \App\Support\PlanCatalog::groups()['formations'] ?? ['plans' => []])
    <section class="fp-section" id="formations" aria-labelledby="formations-title">
        <div class="container">
            <div class="fp-head">
                <span class="eyebrow">Formation TCF Canada</span>
                <h2 id="formations-title">Nos forfaits de <em>formation individuelle</em></h2>
                <p>Des cours particuliers avec un professeur pour préparer l’expression orale et écrite du TCF Canada à votre rythme.</p>
            </div>
            @include('partials.formation-plans', ['plans' => $formationGroup['plans'] ?? []])
        </div>
    </section>
@endsection
