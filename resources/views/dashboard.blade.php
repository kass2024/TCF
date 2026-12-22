@extends('layouts.member')

@section('content')
    @php
        $sections = ['CO', 'CE', 'EE', 'EO'];
        $targetNclc = (int) ($profile['target_nclc'] ?? config('tcf_results.target_nclc', 7));
        $resumePercent = $resumeQuestions > 0 ? min(100, (int) round($resumeAnswered / $resumeQuestions * 100)) : 0;
        $currentPlan = $enrollment?->plan;
        $hasFormation = $formationEnrollment !== null;
        $lessonTotal = $hasFormation ? $formationLessons->totalFor($formationEnrollment) : 0;
        $lessonRemaining = $hasFormation ? $formationLessons->remainingFor($formationEnrollment) : 0;
        $lessonUsed = max(0, $lessonTotal - $lessonRemaining);
    @endphp

    <header class="member-heading dashboard-heading">
        <div>
            <h1>Bonjour {{ $user->name }}</h1>
            <p>
                @if ($currentPlan)
                    Votre accès {{ $currentPlan->name }} est ouvert{{ $enrollment->expires_at ? ' jusqu’au '.$enrollment->expires_at->translatedFormat('j F Y') : '' }}.
                @else
                    Choisissez un forfait pour accéder à votre préparation.
                @endif
            </p>
        </div>
    </header>

    <div class="dashboard-priority">
        @if ($inProgress && $inProgress->test && $enrollment)
            <article class="member-card dashboard-resume">
                <p class="dashboard-eyebrow">Test en cours</p>
                <h2>{{ $inProgress->test->title }}</h2>
                <p>
                    Question {{ min($resumeAnswered + 1, max($resumeQuestions, 1)) }} sur {{ $resumeQuestions }}.
                    @if ($resumeRemaining > 0)
                        Il vous reste {{ $resumeRemaining }} {{ $resumeRemaining > 1 ? 'minutes' : 'minute' }}.
                    @endif
                </p>
                <div class="dashboard-progress" role="progressbar" aria-label="Progression du test" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $resumePercent }}">
                    <span style="width: {{ $resumePercent }}%"></span>
                </div>
                <a class="button button-white" href="{{ route('tests.show', $inProgress->test->slug) }}">Reprendre le test</a>
            </article>
        @else
            <article class="member-card dashboard-resume">
                <p class="dashboard-eyebrow">Pour commencer</p>
                <h2>{{ $stats['attempts'] ? 'Continuez votre entraînement' : 'Passez un premier test de compréhension' }}</h2>
                <p>
                    @if ($enrollment)
                        Choisissez une série de compréhension orale ou écrite et lancez-vous dans les conditions de l’examen.
                    @else
                        Activez un forfait pour débloquer toutes les séries d’entraînement et suivre vos niveaux.
                    @endif
                </p>
                @if ($enrollment)
                    <a class="button button-white" href="{{ route('member.tests') }}">Commencer</a>
                @else
                    <a class="button button-white" href="{{ route('member.plans') }}">Choisir un forfait</a>
                @endif
            </article>
        @endif

        <article class="member-card dashboard-session">
            @if ($hasFormation)
                <p class="dashboard-eyebrow">{{ $nextLesson ? 'Prochain cours' : 'Vos cours' }}</p>
                @if ($nextLesson)
                    <h2>{{ $nextLesson->scheduled_at->translatedFormat('l j F, H\hi') }}</h2>
                    <p>{{ filled($nextLesson->notes) ? $nextLesson->notes : 'Expression orale ou écrite, sur Google Meet avec votre professeur.' }}</p>
                @else
                    <h2>{{ $lessonRemaining }} {{ $lessonRemaining === 1 ? 'cours à planifier' : 'cours à planifier' }}</h2>
                    <p>Elles ont lieu sur Google Meet avec votre professeur. Choisissez le créneau qui vous convient.</p>
                @endif
                <p class="dashboard-session-plan">Mes cours de formation — {{ $formationEnrollment->plan?->name }}</p>
                <div class="dashboard-segments" aria-label="{{ $lessonUsed }} cours utilisés sur {{ $lessonTotal }}">
                    @for ($index = 0; $index < max($lessonTotal, 1); $index++)
                        <span @class(['is-used' => $index < $lessonUsed])></span>
                    @endfor
                </div>
                <p class="dashboard-session-stats">Cours achetés {{ $lessonTotal }} · Cours restants {{ $lessonRemaining }}</p>
                <a class="button button-outline" href="{{ route('member.lessons') }}">Voir mes cours</a>
            @else
                <p class="dashboard-eyebrow">Votre forfait</p>
                <h2>{{ $currentPlan?->name ?? 'Aucun forfait actif' }}</h2>
                @if ($enrollment)
                    <p>{{ $enrollment->plan->formatted_price }} {{ strtoupper($enrollment->plan->currency) }} · {{ $enrollment->plan->accessDurationLabel() }} · {{ $enrollment->expires_at ? 'jusqu’au '.$enrollment->expires_at->translatedFormat('j F Y') : 'accès sans échéance' }}</p>
                    <a class="button button-outline" href="{{ route('member.plans') }}">Gérer mon forfait</a>
                @else
                    <p>Débloquez les tests, les sujets récents et le simulateur avec le forfait adapté à votre objectif.</p>
                    <a class="button button-outline" href="{{ route('member.plans') }}">Choisir un mode de paiement</a>
                @endif
            @endif
        </article>
    </div>

    <section class="dashboard-levels" aria-labelledby="dashboard-levels-title">
        <div class="dashboard-section-head">
            <h2 id="dashboard-levels-title">{{ $stats['attempts'] ? 'Vos niveaux' : 'Votre objectif' }}</h2>
            <div class="dashboard-objective">
                <span class="dashboard-objective-line" aria-hidden="true"></span>
                <span>Objectif : NCLC {{ $targetNclc }} au TCF Canada</span>
                <a class="text-link" href="{{ route('member.profile') }}">Modifier</a>
            </div>
        </div>
        <div class="dashboard-level-grid">
            @foreach ($sections as $section)
                @php
                    $row = $profile['rows'][$section] ?? null;
                    $meta = config('tcf_results.sections.'.$section, []);
                    $label = $meta['label'] ?? $section;
                    $skill = $meta['skill'] ?? '';
                    $reached = $row !== null && ! empty($row['target_nclc_met']);
                @endphp
                @php
                    $currentLevel = $row ? (int) $row['nclc'] : 0;
                    $remainingLevels = $row ? max(0, $targetNclc - $currentLevel) : null;
                @endphp
                <a @class(['member-card', 'dashboard-level-card', 'is-reached' => $reached]) href="{{ $row ? route('member.result', $row['attempt_id']) : route('member.tests', ['skill' => $skill]) }}" aria-label="{{ $label }} : {{ $row ? 'NCLC '.$row['nclc'] : 'aucun résultat' }} · {{ $row ? ($reached ? 'objectif atteint' : 'encore '.$remainingLevels.' niveau'.($remainingLevels > 1 ? 'x' : '')) : 'commencer' }}">
                    <p class="dashboard-level-label">{{ $label }}</p>
                    <p class="dashboard-level-nclc">{{ $row ? 'NCLC '.$row['nclc'] : '—' }}</p>
                    <div class="dashboard-level-bars" aria-hidden="true">
                        @foreach (range(4, 10) as $level)
                            <span @class(['is-filled' => $currentLevel >= $level, 'is-goal' => $level === $targetNclc])></span>
                        @endforeach
                    </div>
                    <p @class(['dashboard-level-status', 'is-reached' => $reached])>
                        @if ($row)
                            {{ $reached ? 'Objectif atteint' : 'Encore '.$remainingLevels.' niveau'.($remainingLevels > 1 ? 'x' : '') }}
                        @else
                            Aucun résultat
                        @endif
                    </p>
                </a>
            @endforeach
        </div>
    </section>

    @if ($stats['attempts'] === 0)
        <section class="dashboard-suite" aria-labelledby="dashboard-todo-title">
            <h2 id="dashboard-todo-title">Trois choses à faire</h2>
            <div class="dashboard-activity-list">
                @foreach ($focusItems as $item)
                    <a class="dashboard-activity-row" href="{{ $item['url'] }}">
                        <div class="dashboard-activity-copy">
                            <strong>{{ $item['title'] }}</strong>
                            <small>{{ $item['detail'] }}</small>
                        </div>
                        <span class="dashboard-activity-value">{{ $item['action'] ?? 'Ouvrir' }}</span>
                        <span class="icon icon-arrow-right dashboard-activity-arrow" aria-hidden="true"></span>
                    </a>
                @endforeach
            </div>
        </section>
    @else
        <div class="dashboard-suite-grid">
            <section aria-labelledby="dashboard-focus-title">
                <h2 id="dashboard-focus-title">À travailler</h2>
                <div class="dashboard-activity-list">
                    @foreach ($focusItems as $item)
                        <a class="dashboard-activity-row" href="{{ $item['url'] }}">
                            <div class="dashboard-activity-copy">
                                <strong>{{ $item['title'] }}</strong>
                                <small>{{ $item['detail'] }}</small>
                            </div>
                            <span class="dashboard-activity-value">{{ $item['action'] ?? 'Ouvrir' }}</span>
                            <span class="icon icon-arrow-right dashboard-activity-arrow" aria-hidden="true"></span>
                        </a>
                    @endforeach
                </div>
            </section>
            <section aria-labelledby="dashboard-results-title">
                <h2 id="dashboard-results-title">Derniers résultats</h2>
                <div class="dashboard-activity-list">
                    @forelse ($recentSubmitted as $attempt)
                        @php
                            $attemptDate = ($attempt->completed_at ?? $attempt->submitted_at)?->translatedFormat('j M Y');
                            $attemptScore = $attempt->score !== null && $attempt->total ? $attempt->score.' sur '.$attempt->total : null;
                        @endphp
                        <a class="dashboard-activity-row" href="{{ route('member.result', $attempt) }}">
                            <div class="dashboard-activity-copy">
                                <strong>{{ $attempt->test?->title ?? 'Série archivée' }}</strong>
                                <small>{{ collect([$attemptDate, $attemptScore])->filter()->implode(', ') ?: '—' }}</small>
                            </div>
                            <span class="dashboard-activity-value">{{ $attempt->nclc ? 'NCLC '.$attempt->nclc : '—' }}</span>
                            <span class="icon icon-arrow-right dashboard-activity-arrow" aria-hidden="true"></span>
                        </a>
                    @empty
                        <a class="dashboard-activity-row" href="{{ route('member.tests') }}">
                            <div class="dashboard-activity-copy">
                                <strong>Aucun résultat pour le moment</strong>
                                <small>Passez votre premier test pour suivre votre progression.</small>
                            </div>
                            <span class="dashboard-activity-value">Commencer</span>
                            <span class="icon icon-arrow-right dashboard-activity-arrow" aria-hidden="true"></span>
                        </a>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
@endsection
