@extends('layouts.site')

@section('body-class', 'listening-page test-page')

@section('content')
    <section class="test-hero" aria-labelledby="test-title">
        <img src="{{ asset('media/listening-headway.jpg') }}" alt="" aria-hidden="true">
        <div class="test-hero-inner">
            <p class="test-hero-eyebrow">{{ $test->skillLabel() }}</p>
            <h1 id="test-title">{{ $test->title }}</h1>
            <p class="test-hero-meta">{{ $test->questions->count() }} questions · {{ $test->duration_minutes }} minutes · {{ $test->level }}</p>
        </div>
    </section>

    <div class="test-wrap"
        data-test-runner
        @if ($trial ?? false)
            data-public="1"
        @else
            data-start-url="{{ route('api.attempts.store', ['test' => $test->slug]) }}"
            data-answers-url="{{ route('api.attempts.answers', ['attempt' => '__ATTEMPT__']) }}"
            data-submit-url="{{ route('api.attempts.submit', ['attempt' => '__ATTEMPT__']) }}"
        @endif
        data-dashboard-url="{{ route('dashboard') }}"
        data-login-url="{{ route('login') }}"
        data-scoring="{{ json_encode($scoring ?? [], JSON_UNESCAPED_UNICODE) }}"
        data-duration="{{ $test->duration_minutes }}">

        <div class="test-card" data-runner-card>
            <p class="test-loading" data-loading>Chargement de votre test…</p>

            <div class="test-toolbar" data-toolbar hidden>
                <div class="test-nav" role="group" aria-label="Aller à une question">
                    @foreach ($test->questions as $index => $question)
                        <button type="button" class="test-nav-btn" data-goto="{{ $index }}" aria-label="Question {{ $question->position }}">{{ $question->position }}</button>
                    @endforeach
                </div>
                <div class="test-legend">
                    <span><i class="test-dot is-current" aria-hidden="true"></i>Actuel</span>
                    <span><i class="test-dot is-answered" aria-hidden="true"></i>Répondu</span>
                    <span><i class="test-dot" aria-hidden="true"></i>À répondre</span>
                    <span class="test-progress" data-progress>0 / {{ $test->questions->count() }} répondues</span>
                </div>
                <button type="button" class="test-review" data-review>Question de révision</button>
            </div>

            <form class="test-form" data-runner-form novalidate hidden>
                @foreach ($test->questions as $index => $question)
                    <fieldset class="test-question @if ($question->image) is-image @endif" data-question="{{ $index }}" data-question-id="{{ $question->id }}" data-position="{{ $question->position }}" @if ($trial ?? false) data-correct-id="{{ $question->options->firstWhere('is_correct', true)?->id }}" data-explanation="{{ $question->explanation }}" @endif @if ($index > 0) hidden @endif>
                        <legend class="test-question-legend">Question {{ $question->position }} :</legend>

                        @if ($question->image)
                            <img class="test-image" src="{{ asset($question->imageSource()) }}" alt="Illustration de la question {{ $question->position }}" loading="lazy" width="1024" height="768">
                        @endif

                        @if ($question->audio)
                            <audio class="test-recording" controls preload="{{ $loop->index < 2 ? 'auto' : 'none' }}" src="{{ $question->audioSource() }}" aria-label="Audio de la question {{ $question->position }}"></audio>
                        @elseif ($question->audio_script)
                            <div class="test-player" data-player>
                                <button type="button" class="test-play" data-play data-document="{{ $question->audio_script }}">
                                    <span class="test-play-icon" aria-hidden="true"></span>
                                    <span class="test-play-label">Écouter le document</span>
                                </button>
                                <span class="test-wave" aria-hidden="true"></span>
                                <span class="test-player-note" data-player-note>Réécoute possible</span>
                            </div>
                        @elseif ($question->document)
                            <div class="test-document">{{ $question->document }}</div>
                        @endif

                        <p class="test-prompt">{{ $question->prompt }}</p>

                        <div class="test-options">
                            @foreach ($question->options as $option)
                                <label class="test-option">
                                    <input type="radio" name="q{{ $question->id }}" value="{{ $option->id }}" data-option-id="{{ $option->id }}">
                                    <span class="test-option-key">{{ $option->label }}</span>
                                    @if ($option->text !== $option->label)
                                        <span class="test-option-text">{{ $option->text }}</span>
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
                <h2 id="test-results-title">Résultats — {{ $test->title }}</h2>
                <p class="test-score" data-score></p>
                <div class="test-result-badges" data-result-badges></div>
                <p class="test-results-note" data-disclaimer>{{ $scoring['disclaimer'] ?? "Score indicatif calculé selon une pondération d'entraînement. Seule l'attestation officielle de France Éducation international fait foi." }}</p>
            </div>
            <div class="test-result-breakdown" data-result-breakdown></div>
            <div class="test-result-extra" data-result-extra></div>
            <ol class="test-review-list" data-review-list></ol>
            <div class="test-results-actions">
                <button type="button" class="test-finish" data-restart>Refaire le test</button>
                <a class="test-step" href="{{ $returnUrl ?? route('dashboard') }}" data-return>{{ $returnLabel ?? 'Retour à mon espace' }}</a>
            </div>
        </section>
    </div>
@endsection
