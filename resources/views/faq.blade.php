@extends('layouts.site')

@section('content')
    @include('partials.banner')
    <section class="section">
        <div class="container article-body">
            @foreach (config('library.faq') as [$question, $answer])
                <details class="faq-item">
                    <summary>{{ $question }} <span class="icon icon-chevron-down" aria-hidden="true"></span></summary>
                    <p>{{ $answer }}</p>
                </details>
            @endforeach
            <div class="button-row section-action">
                <a class="button" href="{{ route('page', 'page-formation') }}#formations">Voir les forfaits</a>
                <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Poser une question</a>
            </div>
        </div>
    </section>
@endsection
