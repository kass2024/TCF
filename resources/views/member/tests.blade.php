@extends('layouts.member')

@section('content')
    <header class="member-heading member-tests-heading">
        <div>
            <h1>Tests d’entraînement</h1>
            <p>{{ number_format($testCount, 0, ',', ' ') }} {{ $testCount === 1 ? 'série' : 'séries' }} · {{ number_format($questionCount, 0, ',', ' ') }} {{ $questionCount === 1 ? 'question' : 'questions' }} {{ $questionCount === 1 ? 'disponible' : 'disponibles' }}</p>
        </div>
        <a class="button button-outline" href="{{ route('member.results') }}">Mes résultats</a>
    </header>

    <div class="member-tests-toolbar">
        <nav class="bank-skill-tabs" aria-label="Choisir une épreuve">
            <a href="{{ route('member.tests', array_filter(['q' => $search])) }}" @if (! isset($skillLabels[$skill])) aria-current="page" @endif>Toutes les épreuves</a>
            @foreach (['listening', 'reading'] as $key)
                @if (isset($skillLabels[$key]))
                    <a href="{{ route('member.tests', array_filter(['skill' => $key, 'q' => $search])) }}" @if ($skill === $key) aria-current="page" @endif>{{ $skillLabels[$key] }}</a>
                @endif
            @endforeach
        </nav>
        <div class="member-test-counters" aria-label="Avancement des tests">
            <span @class(['is-active' => ! isset($skillLabels[$skill])])>Tous {{ $statusCounts['all'] }}</span>
            <span>À faire {{ $statusCounts['todo'] }}</span>
            <span>En cours {{ $statusCounts['in_progress'] }}</span>
            <span>Terminés {{ $statusCounts['done'] }}</span>
        </div>
    </div>

    @unless ($enrollment)
        <p class="member-pending">Un forfait actif est nécessaire pour commencer. <a class="text-link" href="{{ route('member.plans') }}">Voir les forfaits</a></p>
    @endunless

    <details class="member-search-details" @if ($search !== '' || isset($skillLabels[$skill])) open @endif>
        <summary><span class="icon icon-search" aria-hidden="true"></span>Rechercher une série</summary>
        <form class="member-filter" method="GET" action="{{ route('member.tests') }}">
            <div class="field">
                <label for="series-search">Rechercher une série</label>
                <input id="series-search" name="q" value="{{ $search }}" type="search" placeholder="Titre de la série">
            </div>
            <div class="field">
                <label for="series-skill">Épreuve</label>
                <select id="series-skill" name="skill">
                    <option value="">Toutes les épreuves</option>
                    @foreach ($skillLabels as $key => $label)
                        <option value="{{ $key }}" @selected($skill === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="button button-outline" type="submit">Filtrer</button>
            @if ($search !== '' || isset($skillLabels[$skill]))
                <a class="button button-outline" href="{{ route('member.tests') }}">Toutes les séries</a>
            @endif
        </form>
    </details>

    @if ($testGroups->count() > 1)
        <nav class="member-bank-nav" aria-label="Accès rapide par épreuve">
            @foreach ($testGroups as $groupSkill => $series)
                <a class="button button-outline" href="#series-{{ $groupSkill }}">{{ $series->first()->skillLabel() }} ({{ $series->count() }})</a>
            @endforeach
        </nav>
    @endif

    @forelse ($testGroups as $groupSkill => $series)
        <section class="member-section member-bank-section" id="series-{{ $groupSkill }}" aria-labelledby="heading-{{ $groupSkill }}">
            <div class="member-section-heading">
                <h2 id="heading-{{ $groupSkill }}">{{ $series->first()->skillLabel() }}</h2>
                <p class="member-bank-count">{{ $series->count() }} {{ $series->count() === 1 ? 'série' : 'séries' }}</p>
            </div>
            <div class="member-test-grid">
                @foreach ($series as $test)
                    @include('member.test-card')
                @endforeach
            </div>
        </section>
    @empty
        <p>Aucune série ne correspond à votre recherche.</p>
    @endforelse
@endsection
