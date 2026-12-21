@extends('layouts.site')

@section('body-class', 'figma-public-page figma-blog')

@php
    $posts = config('library.blog');
    $featured = array_shift($posts);
    $topics = ['TCF et TEF', '', 'TCF Québec', 'TCF Canada', 'Hors Québec', 'Express Entry', '', 'BC PNP', 'Arrima'];
@endphp

@section('content')
    <section class="figma-public-intro">
        <div class="container">
            @include('partials.figma-page-trail', ['label' => 'Blog'])
            <h1>Blog</h1>
            <p>Guides et actualités sur les tests de français et la préparation au TCF.</p>
            @if ($featured)
                @php
                    [$date, $heading, $summary, $post] = $featured;
                    $featuredUrl = route('post', [...explode('-', $date), $post]);
                @endphp
                <article class="figma-blog-feature">
                    <a href="{{ $featuredUrl }}" aria-hidden="true" tabindex="-1"><img src="{{ asset('media/design/figma-workshop.webp') }}" alt="" width="1024" height="683"></a>
                    <div>
                        <time datetime="{{ $date }}">{{ \Illuminate\Support\Carbon::parse($date)->locale('fr')->isoFormat('D MMMM YYYY') }}</time>
                        <h2><a href="{{ $featuredUrl }}">{{ $heading }}</a></h2><p>{{ $summary }}</p>
                        <a class="design-link" href="{{ $featuredUrl }}">Lire la suite <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                    </div>
                </article>
            @endif
        </div>
    </section>
    <section class="design-section">
        <div class="container">
            <h2>Tous les articles</h2>
            <div class="blog-grid">
                @foreach ($posts as [$date, $heading, $summary, $post])
                    @php
                        $url = route('post', [...explode('-', $date), $post]);
                        $topic = $topics[$loop->index] ?? 'TCF Canada';
                        $illustration = match ($loop->index) {
                            1 => 'media/design/figma-course.webp',
                            6 => 'media/design/figma-workshop.webp',
                            default => null,
                        };
                    @endphp
                    <article class="blog-card">
                        <a @class(['figma-blog-cover', 'is-dark' => in_array($loop->index, [0,4,8], true)]) href="{{ $url }}" aria-hidden="true" tabindex="-1">
                            @if ($illustration)<img src="{{ asset($illustration) }}" alt="" loading="lazy">@else<span>{{ $topic }}</span>@endif
                        </a>
                        <div class="post-copy">
                            <time datetime="{{ $date }}">{{ \Illuminate\Support\Carbon::parse($date)->locale('fr')->isoFormat('D MMMM YYYY') }}</time>
                            <h3><a href="{{ $url }}">{{ $heading }}</a></h3>
                            <p>{{ $summary }}</p>
                            <a class="design-link" href="{{ $url }}" aria-label="Lire la suite · {{ $heading }}">Lire la suite <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @include('partials.figma-public-cta')
@endsection