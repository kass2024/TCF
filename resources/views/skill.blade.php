@extends('layouts.site')

@php($guide = config('library.practice.'.$page['skill']))
@php($skill = config('tcf.skills.'.$page['skill']))

@section('content')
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
            @isset($skill['method'])
                <div class="button-row section-action">
                    <a class="button" href="{{ route('page', $skill['path']) }}">Voir les sujets récents</a>
                    <a class="button button-outline" href="{{ route('simulator') }}">Accéder au simulateur</a>
                </div>
            @else
                <div class="button-row section-action">
                    <a class="button" href="{{ route('practice') }}">Accéder aux tests d’entraînement</a>
                    <a class="button button-outline" href="#entrainement">Voir les forfaits</a>
                </div>
            @endisset
        </div>
    </section>
    @unless(isset($skill['method']))
        @include('partials.plans', ['groupId' => 'entrainement', 'group' => config('tcf.groups.entrainement')])
    @endunless
@endsection
