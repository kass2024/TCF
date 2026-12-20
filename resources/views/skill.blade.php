@extends('layouts.site')

@php($skill = config('tcf.skills.'.$page['skill']))
@php($methodology = config('content.methodology.'.$page['skill']))

@if (in_array($page['skill'], ['lecture', 'ecoute'], true))
    @section('body-class', 'listening-page comprehension-page')
@endif

@section('content')
    @if (in_array($page['skill'], ['lecture', 'ecoute'], true))
        @include('partials.comprehension-preparation', ['mode' => $page['skill']])
        @include('partials.plans', ['groupId' => 'entrainement'])
        @include('partials.plans', ['groupId' => 'formations'])
    @elseif ($methodology)
        @include('partials.banner', ['intro' => $methodology['intro']])
        <section class="section">
            <div class="container article-body">
                @include('partials.content-sections', ['sections' => $methodology['sections']])
                <div class="button-row section-action">
                    <a class="button" href="{{ route('page', $skill['path']) }}">Voir les sujets récents</a>
                    <a class="button button-outline" href="{{ route('simulator') }}">Accéder au simulateur</a>
                </div>
            </div>
        </section>
    @else
        @php($guide = config('library.practice.'.$page['skill']))
        @include('partials.banner', ['intro' => $guide['format']])
        <section class="section">
            <div class="container">
                <div class="guide-grid">
                    @foreach ($guide['tips'] as [$heading, $text])
                        <article class="guide-card">
                            <span class="skill-icon"><span class="icon icon-{{ $skill['icon'] }}" aria-hidden="true"></span></span>
                            <h2>{{ $heading }}</h2>
                            <p>{{ $text }}</p>
                        </article>
                    @endforeach
                </div>
                <div class="button-row section-action">
                    <a class="button" href="{{ route('practice') }}">Accéder aux tests d’entraînement</a>
                    <a class="button button-outline" href="#entrainement">Voir les forfaits</a>
                </div>
            </div>
        </section>
        @include('partials.plans', ['groupId' => 'entrainement'])
    @endif
@endsection
