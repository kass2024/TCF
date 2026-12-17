@extends('layouts.site')

@php($questions = $test['questions'])

@section('body-class', 'listening-page test-page')

@section('content')
    <section class="test-hero" aria-labelledby="test-title">
        <img src="{{ asset('media/listening-headway.jpg') }}" alt="" aria-hidden="true">
        <div class="test-hero-inner">
            <p class="test-hero-eyebrow">Compréhension orale</p>
            <h1 id="test-title">{{ $test['title'] }}</h1>
            <p class="test-hero-meta">{{ count($questions) }} questions · {{ $test['duration'] }} minutes · une seule écoute par document</p>
        </div>
    </section>

    <div class="test-wrap">
        <div class="test-card" data-test-card>
            <div class="test-toolbar">
                <div class="test-nav" role="group" aria-label="Aller à une question">
                    @foreach ($questions as $index => $question)
                        <button type="button" class="test-nav-btn" data-goto="{{ $index }}" aria-label="Question {{ $index + 1 }}" @if ($index === 0) aria-current="true" @endif>{{ $index + 1 }}</button>
                    @endforeach
                </div>
                <div class="test-legend">
                    <span><i class="test-dot is-current" aria-hidden="true"></i>Actuel</span>
                    <span><i class="test-dot is-answered" aria-hidden="true"></i>Répondu</span>
                    <span><i class="test-dot" aria-hidden="true"></i>À répondre</span>
                    <span class="test-progress" data-progress>0 / {{ count($questions) }} répondues</span>
                </div>
                <button type="button" class="test-review" data-review>Question de révision</button>
            </div>

            <form class="test-form" data-listening-test data-duration="{{ $test['duration'] }}" novalidate>
                @foreach ($questions as $index => $question)
                    <fieldset class="test-question" data-question="{{ $index }}" data-answer="{{ $question['answer'] }}" @if ($index > 0) hidden @endif>
                        <legend class="test-question-legend">Question {{ $index + 1 }} :</legend>

                        @if (($question['type'] ?? 'audio') === 'image')
                            <img class="test-image" src="{{ asset($question['image']) }}" alt="{{ $question['image_alt'] }}" width="1024" height="768">
                        @endif

                        <div class="test-player" data-player>
                            <button type="button" class="test-play" data-play data-document="{{ $question['document'] }}" aria-label="Écouter le document sonore de la question {{ $index + 1 }}">
                                <span class="test-play-icon" aria-hidden="true"></span>
                                <span class="test-play-label">Écouter le document</span>
                            </button>
                            <span class="test-wave" aria-hidden="true"></span>
                            <span class="test-player-note" data-player-note>Une seule écoute</span>
                        </div>

                        <p class="test-prompt">{{ $question['question'] }}</p>

                        <div class="test-options">
                            @foreach ($question['options'] as $key => $option)
                                <label class="test-option" data-option-text="{{ $option }}">
                                    <input type="radio" name="q{{ $index + 1 }}" value="{{ $key }}">
                                    <span class="test-option-key">{{ $key }}</span>
                                    @if (($question['type'] ?? 'audio') !== 'image')
                                        <span class="test-option-text">{{ $option }}</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach

                <div class="test-footer">
                    <button type="button" class="test-step" data-prev>← Précédent</button>
                    <p class="test-timer"><span>Limite de temps</span> <output data-timer>--:--</output></p>
                    <button type="button" class="test-step" data-next>Suivant →</button>
                    <button type="submit" class="test-finish">Terminer le test</button>
                </div>
                <p class="test-status" data-status role="status"></p>
            </form>
        </div>

        <section class="test-results" data-results hidden aria-labelledby="test-results-title">
            <div class="test-results-head">
                <h2 id="test-results-title">Résultats — {{ $test['title'] }}</h2>
                <p class="test-score" data-score></p>
                <p class="test-results-note">Chaque question n’a qu’une seule bonne réponse. Relisez les explications pour progresser.</p>
            </div>
            <ol class="test-review-list">
                @foreach ($questions as $index => $question)
                    <li data-review-item="{{ $index }}">
                        <p class="test-review-title">
                            <span>Question {{ $index + 1 }}</span>
                            <span class="test-review-state" data-review-state></span>
                        </p>
                        <p class="test-review-answer" data-review-answer></p>
                        <p class="test-review-explanation">{{ $question['explanation'] }}</p>
                    </li>
                @endforeach
            </ol>
            <div class="test-results-actions">
                <button type="button" class="test-finish" data-restart>Recommencer le test</button>
                <a class="test-step" href="{{ route('page', 'comprehension-orale-gr') }}">Retour à la préparation</a>
            </div>
        </section>
    </div>
@endsection
