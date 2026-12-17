@extends('layouts.site')

@section('content')
    @include('partials.banner')
    <section class="section">
        <article class="container article-body">
            <time datetime="{{ $date }}">{{ \Illuminate\Support\Carbon::parse($date)->locale('fr')->isoFormat('D MMMM YYYY') }}</time>
            @if (is_file(public_path($image)))
                <img class="editorial-image article-image section-action" src="{{ asset($image) }}" alt="" width="1024" height="538">
            @endif
            <p>{{ $summary }}</p>
            <p>Le texte intégral de cet article reste à importer dans l’aperçu local.</p>
            <div class="button-row section-action">
                <a class="button button-outline" href="{{ route('page', 'blog') }}">Retour au blog</a>
            </div>
        </article>
    </section>
@endsection
