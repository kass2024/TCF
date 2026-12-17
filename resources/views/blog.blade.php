@extends('layouts.site')

@section('content')
    @include('partials.banner', ['intro' => 'Guides et actualités sur les tests de français et la préparation au TCF.'])
    <section class="section">
        <div class="container">
            <div class="blog-grid">
                @foreach (config('library.blog') as [$date, $heading, $summary, $post])
                    @php($url = route('post', [...explode('-', $date), $post]))
                    <article class="blog-card">
                        @if (is_file(public_path('media/blog-'.($loop->index + 1).'.jpg')))
                            <a class="post-media" href="{{ $url }}" aria-hidden="true" tabindex="-1"><img src="{{ asset('media/blog-'.($loop->index + 1).'.jpg') }}" alt="" width="640" height="360" loading="lazy"></a>
                        @endif
                        <div class="post-copy">
                            <time datetime="{{ $date }}">{{ \Illuminate\Support\Carbon::parse($date)->locale('fr')->isoFormat('D MMMM YYYY') }}</time>
                            <h2><a href="{{ $url }}">{{ $heading }}</a></h2>
                            <p>{{ $summary }}</p>
                            <a class="text-link" href="{{ $url }}" aria-label="Lire la suite · {{ $heading }}">Lire la suite <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endsection
