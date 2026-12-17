@extends('layouts.site')

@section('content')
    @include('partials.banner', ['intro' => 'Entraînez-vous avec des sujets récents pour réussir le TCF Canada.'])
    <section class="section">
        <div class="container">
            <div class="archive-toolbar">
                <form method="get" action="{{ route('page', $slug) }}" class="filter-form">
                    <label for="archive-year">Année</label>
                    <select id="archive-year" name="annee">
                        <option value="">Toutes les années</option>
                        @foreach (array_keys($archives) as $year)
                            <option value="{{ $year }}" @selected((string) $year === $yearFilter)>{{ $year }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="button">Filtrer</button>
                </form>
                <a class="text-link" href="{{ route('page', config('tcf.skills.'.$page['skill'].'.method')) }}">Voir la méthodologie <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
            </div>
            @foreach ($archives as $year => $months)
                @continue($yearFilter !== '' && (string) $year !== $yearFilter)
                <section class="archive-year" aria-labelledby="year-{{ $year }}">
                    <h2 id="year-{{ $year }}">{{ $year }}</h2>
                    <ul class="month-grid">
                        @foreach ($months as $month)
                            <li><a href="{{ route('topic', $month['path']) }}"><span class="icon icon-calendar-days" aria-hidden="true"></span>{{ $month['label'] }} <span class="icon icon-arrow-right" aria-hidden="true"></span></a></li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </section>
@endsection
