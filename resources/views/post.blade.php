@extends('layouts.site')

@php($post = config('posts.'.$slug))

@section('content')
    @include('partials.banner')
    <section class="section">
        <article class="container article-body">
            <time class="updated" datetime="{{ $date }}">{{ \Illuminate\Support\Carbon::parse($date)->locale('fr')->isoFormat('D MMMM YYYY') }}</time>
            @if (is_file(public_path($image)))
                <img class="editorial-image article-image section-action" src="{{ asset($image) }}" alt="Illustration de l’article : {{ $title }}" width="1024" height="538">
            @endif
            <p class="lead">{{ $post['lead'] ?? $summary }}</p>
            @if ($post)
                @include('partials.content-sections', ['sections' => $post['sections']])
            @endif
            <div class="button-row section-action">
                <a class="button button-outline" href="{{ route('page', 'blog') }}">Retour au blog</a>
                <a class="button" href="{{ route('page', 'page-formation') }}#formations">Découvrir les forfaits</a>
            </div>
        </article>
    </section>
@endsection
