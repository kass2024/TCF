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
    @foreach (\App\Support\PlanCatalog::groups() as $groupId => $group)
        @include('partials.plans', ['groupId' => $groupId, 'group' => $group])
    @endforeach
@endsection
