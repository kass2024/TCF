@extends('layouts.site')

@section('body-class', 'archive-page')

@section('content')
    @include('partials.banner', ['intro' => 'Entraînez-vous avec des sujets récents pour réussir le TCF Canada.'])
    <section class="section archive-section">
        <div class="container">
            <div class="archive-months">
                @foreach ($archives as $year => $months)
                    @continue($yearFilter !== '' && (string) $year !== $yearFilter)
                    @foreach ($months as $month)
                        <a class="archive-month" href="{{ route('topic', $month['path']) }}">
                            <span class="archive-chevrons" aria-hidden="true">
                                <span class="icon icon-chevron-right"></span><span class="icon icon-chevron-right"></span>
                            </span>
                            <span>{{ $month['label'] }}</span>
                        </a>
                    @endforeach
                @endforeach
            </div>
        </div>
    </section>
@endsection
