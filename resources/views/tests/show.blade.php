@extends('layouts.site')

@section('body-class', 'listening-page test-page figma-runner')
@section('compact-label', ($trial ?? false) ? 'Retour à l’entraînement' : 'Retour aux tests')
@section('compact-link', ($trial ?? false) ? ($returnUrl ?? route('practice')) : route('member.tests'))

@section('content')
    @php
        $readingPassages = new \App\Support\ReadingPassages();
    @endphp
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

        <section class="figma-test-intro" data-test-intro>
            <p class="eyebrow">TCF Canada · {{ ($trial ?? false) ? 'Essai gratuit' : $test->skillLabel() }}</p>
            <h1>{{ $test->title }}</h1>
            <p>{{ $test->skillLabel() }}. Installez-vous au calme avant de commencer.</p>
            <div class="member-metrics test-intro-stats" aria-label="Format du test">
                <div class="member-mini"><strong>{{ $test->questions->count() }}</strong><span>questions</span></div>
                <div class="member-mini"><strong>{{ $test->duration_minutes }}</strong><span>minutes</span></div>
                <div class="member-mini"><strong>{{ $test->questions->first()?->options->count() ?? 0 }}</strong><span>choix</span></div>
            </div>
            <article class="figma-intro-panel figma-intro-questions">
                <h2>Les {{ $test->questions->count() }} questions de ce test</h2>
                <p>Vous pouvez vous déplacer librement entre les questions et marquer celles à revoir.</p>
                <div class="test-intro-numbers" aria-label="Numéros des questions">
                    @foreach ($test->questions as $question)
                        <span>{{ $question->position }}</span>
                    @endforeach
                </div>
            </article>
            <article class="figma-intro-panel figma-intro-rules">
                <h2>Avant de commencer</h2>
                <ul class="figma-intro-checks">
                    @if ($test->skill === 'listening')
                        <li>Réglez le volume avant d’écouter les extraits.</li>
                        <li>Vous pouvez réécouter les documents sonores pendant cet entraînement.</li>
                    @endif
                    <li>Consultez le minuteur pendant l’épreuve.</li>
                    <li>Utilisez la navigation pour retrouver ou marquer une question.</li>
                    <li>Une seule réponse est correcte parmi les propositions.</li>
                </ul>
            </article>
            @if ($test->skill === 'listening')
                <div class="figma-sound-check">
                    <div>
                        <strong>Vérifiez votre son</strong>
                        <p>Réglez le volume avant l’écoute des extraits.</p>
                    </div>
                    <button type="button" class="button button-outline" data-test-sound>Vérifier le son</button>
                </div>
            @endif
            <div class="button-row figma-intro-actions">
                <button type="button" class="button" data-test-start>Commencer le test</button>
                <a class="button button-outline" href="{{ $returnUrl ?? route('member.tests') }}">Retour aux tests</a>
            </div>
            <noscript><p>Activez JavaScript pour démarrer le test.</p></noscript>
        </section>
        <header class="figma-test-heading" data-test-heading hidden>
            <div><h1>{{ $test->title }}</h1><p>TCF Canada · <span data-test-position>Question 1 sur {{ $test->questions->count() }}</span></p></div>
            <p class="test-timer"><span class="icon icon-clock" aria-hidden="true"></span><output data-timer aria-label="Temps restant">--:--</output></p>
            <a class="text-link" href="{{ $returnUrl ?? route('member.tests') }}">{{ ($trial ?? false) ? 'Quitter' : 'Enregistrer et quitter' }}</a>
        </header>
        <div class="test-card" data-runner-card hidden>
            <p class="test-loading" data-loading>Chargement de votre test…</p>

            <div class="test-toolbar" data-toolbar hidden>
                <div class="figma-question-header"><h2>Questions</h2><span class="test-progress" data-progress>0 réponse sur {{ $test->questions->count() }}</span></div>
                <div class="test-nav" role="group" aria-label="Aller à une question">
                    @foreach ($test->questions as $index => $question)
                        <button type="button" class="test-nav-btn" data-goto="{{ $index }}" aria-label="Question {{ $question->position }}">{{ $question->position }}</button>
                    @endforeach
                </div>
                <div class="test-legend">
                    <span><i class="test-dot is-current" aria-hidden="true"></i>Actuelle</span>
                    <span><i class="test-dot is-answered" aria-hidden="true"></i>Répondu</span>
                    <span><i class="test-dot" aria-hidden="true"></i>À répondre</span>
                    <span><i class="test-dot is-review" aria-hidden="true"></i>À revoir</span>
                </div>
                <button type="button" class="test-finish test-finish-secondary" data-test-confirm>Terminer le test</button>
                <button type="button" class="text-link figma-first-unanswered" data-review>Première question sans réponse</button>
                @unless ($trial ?? false)<p class="figma-test-note">Vos réponses sont enregistrées automatiquement.</p>@endunless
            </div>

            <form id="test-answer-form" class="test-form" data-runner-form novalidate hidden>
                <div class="figma-mark-review"><button type="button" class="test-review" data-test-flag aria-pressed="false"><span aria-hidden="true">⚐</span> <span>Marquer à revoir</span></button></div>
                @foreach ($test->questions as $index => $question)
                    <fieldset class="test-question" data-question="{{ $index }}" data-question-id="{{ $question->id }}" data-position="{{ $question->position }}" @if ($trial ?? false) data-correct-id="{{ $question->options->firstWhere('is_correct', true)?->id }}" data-explanation="{{ $question->explanation }}" @endif @if ($index > 0) hidden @endif>
                        <legend class="test-question-legend">Question {{ $question->position }}</legend>

                        @php
                            $imageBesideAnswers = $test->skill === 'listening' && $question->image;
                            $transcription = $test->skill === 'reading' ? $readingPassages->transcription($question) : null;
                        @endphp
                        @if ($question->image && ! $imageBesideAnswers && $transcription === null)
                            <div class="test-document test-document-image">
                                @include('tests.question-image')
                            </div>
                        @endif

                        @if ($question->audio)
                            @include('tests.recording')
                        @elseif ($question->audio_script)
                            <div class="test-player" data-player>
                                <button type="button" class="test-play" data-play data-document="{{ $question->audio_script }}">
                                    <span class="test-play-icon" aria-hidden="true"></span>
                                    <span class="test-play-label">Écouter le document</span>
                                </button>
                                @include('tests.waveform')
                                <span class="test-player-note" data-player-note>Réécoute possible</span>
                            </div>
                        @elseif ($test->skill === 'reading' && filled($passage = ($transcription ?? $question->document)))
                            @include('tests.reading-passage', ['passage' => $passage])
                        @elseif ($question->document)
                            <div class="test-document">{{ $question->document }}</div>
                        @endif

                        <p class="test-prompt">{{ $test->skill === 'reading' ? $readingPassages->prompt($question) : $question->prompt }}</p>

                        <div @class(['test-answer-layout', 'test-answer-layout-illustrated' => $imageBesideAnswers])>
                            @if ($imageBesideAnswers)
                                @include('tests.question-image')
                            @endif
                            <div class="test-options">
                            @foreach ($question->options as $option)
                                <label class="test-option">
                                    <input type="radio" name="q{{ $question->id }}" value="{{ $option->id }}" data-option-id="{{ $option->id }}">
                                    <span class="test-option-key">{{ $option->label }}</span>
                                    <span class="test-option-text">{{ filled($option->text) && $option->text !== $option->label ? $option->text : 'Proposition '.$option->label }}</span>
                                </label>
                            @endforeach
                            </div>
                        </div>
                    </fieldset>
                @endforeach

                <div class="test-footer">
                    <button type="button" class="test-step" data-prev>Précédent</button>
                    <button type="button" class="test-step" data-next>Suivant</button>
                </div>
                <p class="test-status" data-status role="status"></p>
            </form>
        </div>

        <dialog class="figma-finish-dialog" data-finish-dialog aria-labelledby="finish-heading">
            <h2 id="finish-heading">Terminer le test ?</h2>
            <p data-finish-summary></p>
            <div class="button-row section-action">
                <form method="dialog"><button class="button button-outline" type="submit">Revenir au test</button></form>
                <button class="button" type="submit" form="test-answer-form">Terminer et voir mon résultat</button>
            </div>
        </dialog>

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
