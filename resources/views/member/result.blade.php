@extends('layouts.member')

@section('content')
    @php
        $r = $result;
        $durationUsed = (int) ($r['duration_seconds'] ?? 0);
        $durationAllowed = (int) ($r['time_allowed_seconds'] ?? 0);
        $fmtDuration = fn (int $seconds) => sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
        $date = $attempt->completedAt()?->translatedFormat('j F Y, H:i') ?? '';
        $questions = collect($r['questions']);
        $firstError = $questions->firstWhere('is_correct', false);
        $readingPassages = new \App\Support\ReadingPassages();
        $readingQuestions = $r['skill'] === 'reading' ? $attempt->test->questions->keyBy('id') : collect();
    @endphp

    <div class="result-page">
        <header class="result-head">
            <div>
                <p class="result-kicker">{{ $r['section'] }} — {{ $r['section_label'] }}</p>
                <h1>{{ $r['test']['title'] ?? 'Test' }}</h1>
                <p class="result-date">Terminé le {{ $date }}@if ($durationUsed > 0) · Temps utilisé : {{ $fmtDuration($durationUsed) }} / {{ $fmtDuration($durationAllowed) }}@endif</p>
            </div>
            <div class="button-row result-head-actions">
                @if ($firstError)
                    <a class="button" href="#question-{{ $firstError['position'] }}">Revoir mes erreurs</a>
                @endif
                <a class="button button-outline" href="{{ route('member.results') }}">Retour aux résultats</a>
            </div>
        </header>

        @if ($r['is_pending'])
            <section class="result-pending" aria-live="polite" data-pending-result>
                <h2>En cours de correction</h2>
                <p>Votre copie {{ $r['section_label'] }} a bien été enregistrée. La correction sera disponible dès que la note sera saisie.</p>
                @if (! empty($r['task_grades']))
                    <div class="result-task-grid">
                        @foreach ($r['task_grades'] as $index => $grade)
                            <span>Tâche {{ $index + 1 }} : {{ $grade }} / 20</span>
                        @endforeach
                    </div>
                @endif
                <div class="result-actions" style="justify-content:center">
                    <a class="button" href="{{ route('member.result', $attempt) }}">Actualiser</a>
                    <a class="button button-outline" href="{{ $r['test_url'] ?? route('member.tests') }}">Refaire le test</a>
                </div>
                <p class="result-disclaimer" style="text-align:left">{{ $r['disclaimer'] }}</p>
            </section>
            <script>
                window.setTimeout(() => window.location.reload(), 15000);
            </script>
        @else
            <section class="result-hero" aria-label="Score">
                <div class="result-score-card">
                    <p class="result-kicker">Niveau atteint</p>
                    <p class="result-big">{{ is_numeric($r['nclc']) ? 'NCLC '.$r['nclc'] : $r['nclc'] }}</p>
                    <div class="result-score-copy">
                        <p>{{ $r['score'] }} / {{ $r['total'] }} points @if (! $r['is_expression']) · {{ $r['correct_count'] ?? 0 }} bonnes réponses sur {{ $questions->count() }}@endif</p>
                        <p>Votre objectif, NCLC {{ $r['target_nclc'] }}, {{ $r['target_nclc_met'] ? 'est atteint.' : 'n’est pas encore atteint.' }}</p>
                    </div>
                    <div class="result-badges">
                        <span class="result-badge"><strong>CECR {{ $r['cefr'] }}</strong></span>
                    </div>
                </div>
                @if (! $r['is_expression'] && ! empty($r['bands']))
                <section class="result-bands">
                    <h2>Par niveau de difficulté</h2>
                    @foreach ($r['bands'] as $band)
                        <div class="band-row">
                            <span class="band-label">{{ $band['level'] }}</span>
                            <span class="band-track" aria-hidden="true">
                                <span class="band-fill" style="width: {{ $band['total'] ? round($band['correct'] / $band['total'] * 100) : 0 }}%"></span>
                            </span>
                            <span class="band-count">{{ $band['correct'] }} sur {{ $band['total'] }}</span>
                        </div>
                    @endforeach
                </section>
                @endif
            </section>

            @if ($r['is_expression'])
                <section class="result-bands">
                    <h2>Détail de la correction</h2>
                    @if (! empty($r['task_grades']))
                        <div class="result-task-grid" style="justify-content:flex-start">
                            @foreach ($r['task_grades'] as $index => $grade)
                                <span>Tâche {{ $index + 1 }} : {{ $grade }} / 20</span>
                            @endforeach
                        </div>
                    @else
                        <p>Note finale : {{ $r['score'] }} / {{ $r['total'] }}.</p>
                    @endif
                    <p class="result-disclaimer">Source de correction : {{ $r['grading_source'] === 'ai_rubric' ? 'rubrique IA' : 'correcteur humain' }}.</p>
                </section>
            @endif

            <p class="result-disclaimer">{{ $r['disclaimer'] }}</p>

            <div class="result-actions">
                <a class="button" href="{{ $r['test_url'] ?? route('tests.show', $r['test']['slug']) }}">Refaire le test</a>
                <a class="button button-outline" href="{{ $r['next_test_url'] ?? route('member.tests') }}">Test suivant</a>
                <a class="button button-outline" href="{{ route('member.profile') }}">Voir mon profil TCF</a>
                @if (! empty($r['certificate_url']))
                    <a class="button button-outline" href="{{ $r['certificate_url'] }}" target="_blank" rel="noopener">Attestation d’entraînement (TEST)</a>
                @endif
            </div>

            @if ($questions->isNotEmpty())
                <section class="result-review" aria-labelledby="review-heading">
                    <div class="result-review-head">
                        <h2 id="review-heading">Vos réponses</h2>
                        <p class="result-legend"><i aria-hidden="true"></i>Bordure rouge : réponse incorrecte</p>
                    </div>
                    <nav class="question-grid" aria-label="Accès aux questions">
                        @foreach ($questions as $question)
                            <a href="#question-{{ $question['position'] }}"
                                class="{{ $question['is_correct'] ? 'is-correct' : 'is-wrong' }}"
                                aria-label="Question {{ $question['position'] }} {{ $question['is_correct'] ? 'correcte' : 'incorrecte' }}">{{ $question['position'] }}</a>
                        @endforeach
                    </nav>

                    @foreach ($questions as $question)
                        <article class="result-question" id="question-{{ $question['position'] }}">
                            <div class="result-question-head">
                                <h3>Question {{ $question['position'] }}@if ($attempt->test?->level), niveau {{ $attempt->test->level }}@endif</h3>
                                <span class="result-state {{ $question['is_correct'] ? 'is-correct' : 'is-wrong' }}">
                                    {{ $question['is_correct'] ? '✅ Correcte' : '❌ Incorrecte' }}
                                </span>
                            </div>
                            @php
                                $readingQuestion = $readingQuestions->get($question['id']);
                                $transcription = $readingPassages->transcription($readingQuestion);
                                $displayPrompt = $r['skill'] === 'reading' && $readingQuestion
                                    ? $readingPassages->prompt($readingQuestion)
                                    : $question['prompt'];
                            @endphp

                            @if ($r['skill'] !== 'reading')
                                <p class="result-prompt">{{ $displayPrompt }}</p>
                            @endif

                            @if (! empty($question['image']) && $transcription === null)
                                <img class="test-image" src="{{ $question['image'] }}" alt="Illustration de la question {{ $question['position'] }}" loading="lazy">
                            @endif

                            @if (! empty($question['audio']))
                                <audio class="result-audio" controls preload="none" src="{{ $question['audio'] }}"></audio>
                            @elseif (! empty($question['audio_script']))
                                <button type="button" class="button button-outline" data-replay="{{ $question['audio_script'] }}" style="margin-top:.65rem">▶ Réécouter le document</button>
                                <details class="result-document">
                                    <summary>Transcription du document</summary>
                                    <p>{{ $question['audio_script'] }}</p>
                                </details>
                            @elseif ($r['skill'] === 'reading' && filled($passage = ($transcription ?? $question['document'])))
                                @include('tests.reading-passage', ['passage' => $passage])
                            @elseif (! empty($question['document']))
                                <div class="result-document">{{ $question['document'] }}</div>
                            @endif

                            @if ($r['skill'] === 'reading')
                                <p class="result-prompt">{{ $displayPrompt }}</p>
                            @endif

                            <div class="result-answer-grid">
                                <div class="result-answer-line {{ $question['is_correct'] ? 'is-correct' : 'is-wrong' }}">
                                    <strong>Votre réponse :</strong>
                                    @if ($question['selected_option_id'])
                                        {{ $question['selected_label'] }}@if ($question['selected_text'] && $question['selected_text'] !== $question['selected_label']) — {{ $question['selected_text'] }}@endif
                                    @else
                                        Aucune réponse
                                    @endif
                                </div>
                                @unless ($question['is_correct'])
                                    <div class="result-answer-line">
                                        <strong>Bonne réponse :</strong>
                                        {{ $question['correct_label'] }}@if ($question['correct_text'] && $question['correct_text'] !== $question['correct_label']) — {{ $question['correct_text'] }}@endif
                                    </div>
                                @endunless
                            </div>

                            @if (! empty($question['explanation']))
                                <p class="result-explanation"><strong>Explication :</strong> {{ $question['explanation'] }}</p>
                            @endif
                        </article>
                    @endforeach
                </section>
            @endif
        @endif
    </div>
    <script>
        document.querySelectorAll('[data-replay]').forEach((button) => {
            button.addEventListener('click', () => {
                if (!('speechSynthesis' in window)) return;
                window.speechSynthesis.cancel();
                const utterance = new SpeechSynthesisUtterance(button.dataset.replay || '');
                utterance.lang = 'fr-CA';
                utterance.rate = 0.95;
                window.speechSynthesis.speak(utterance);
            });
        });
    </script>
@endsection
