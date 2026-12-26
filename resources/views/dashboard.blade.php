@extends('layouts.member')

@section('content')
    @php
        $sections = ['CO' => 'headphones', 'CE' => 'book-open', 'EE' => 'pen-line', 'EO' => 'mic'];
        $targetNclc = (int) ($profile['target_nclc'] ?? config('tcf_results.target_nclc', 7));
        $resumePercent = $resumeQuestions > 0 ? min(100, (int) round($resumeAnswered / $resumeQuestions * 100)) : 0;
        $currentPlan = $enrollment?->plan;
        $hasFormation = $formationEnrollment !== null;
        $lessonTotal = $hasFormation ? $formationLessons->totalFor($formationEnrollment) : 0;
        $lessonRemaining = $hasFormation ? $formationLessons->remainingFor($formationEnrollment) : 0;
        $lessonUsed = max(0, $lessonTotal - $lessonRemaining);
    @endphp

    <div class="portal-dashboard-hero">
        <header class="portal-welcome">
            <div class="portal-welcome-content">
                <p class="portal-welcome-label"><span class="icon icon-graduation-cap" aria-hidden="true"></span>Préparation au TCF Canada</p>
                <h1>Bonjour {{ $user->name }}</h1>
                <p>{{ $enrollment ? 'Retrouvez vos entraînements, vos cours et vos résultats.' : 'Choisissez un forfait pour commencer votre préparation.' }}</p>
            </div>
        </header>

        <section class="portal-current-plan" aria-labelledby="portal-current-plan-heading">
            <div class="portal-plan-top">
                <span class="portal-tile-icon icon icon-layers" aria-hidden="true"></span>
                @if ($currentPlan)
                    <span class="portal-plan-status"><span class="icon icon-circle-check" aria-hidden="true"></span>Accès actif</span>
                @endif
            </div>
            <div>
                <p class="portal-card-label">Forfait actuel</p>
                <h2 id="portal-current-plan-heading">{{ $currentPlan?->name ?? 'Aucun forfait actif' }}</h2>
                @if ($currentPlan)
                    <p class="portal-plan-expiry">
                        <span class="icon icon-calendar-days" aria-hidden="true"></span>
                        {{ $enrollment->expires_at ? 'Valable jusqu’au '.$enrollment->expires_at->translatedFormat('j F Y') : 'Accès sans échéance' }}
                    </p>
                @endif
            </div>
            <a class="portal-inline-link" href="{{ route('member.plans') }}">
                {{ $currentPlan ? 'Gérer mon forfait' : 'Choisir un mode de paiement' }}
                <span class="icon icon-arrow-right" aria-hidden="true"></span>
            </a>
        </section>
    </div>

    <div class="portal-dashboard-work">
        <article class="member-card portal-task-card">
            <div class="portal-task-heading">
                <span class="portal-tile-icon icon icon-book-open" aria-hidden="true"></span>
                <p class="portal-card-label">{{ $inProgress && $inProgress->test && $enrollment ? 'Test en cours' : 'Entraînement' }}</p>
            </div>
            @if ($inProgress && $inProgress->test && $enrollment)
                <h2>{{ $inProgress->test->title }}</h2>
                <p>
                    Question {{ min($resumeAnswered + 1, max($resumeQuestions, 1)) }} sur {{ $resumeQuestions }}.
                    @if ($resumeRemaining > 0)
                        Il vous reste {{ $resumeRemaining }} {{ $resumeRemaining > 1 ? 'minutes' : 'minute' }}.
                    @endif
                </p>
                <div class="portal-test-progress">
                    <progress value="{{ $resumePercent }}" max="100" aria-label="Progression du test"></progress>
                    <span aria-hidden="true">{{ $resumePercent }} %</span>
                </div>
                <a class="button portal-task-action" href="{{ route('tests.show', $inProgress->test->slug) }}">Reprendre le test<span class="icon icon-arrow-right" aria-hidden="true"></span></a>
            @else
                <h2>{{ $stats['attempts'] ? 'Poursuivez votre entraînement' : 'Passez un premier test' }}</h2>
                <p>{{ $enrollment ? 'Choisissez une série de compréhension orale ou écrite.' : 'Explorez les séries et choisissez le forfait qui vous donne accès aux tests.' }}</p>
                <a class="button portal-task-action" href="{{ route('member.tests') }}">
                    {{ $enrollment ? 'Commencer' : 'Voir les tests' }}<span class="icon icon-arrow-right" aria-hidden="true"></span>
                </a>
            @endif
        </article>

        <article class="member-card portal-task-card">
            <div class="portal-task-heading">
                <span class="portal-tile-icon icon icon-calendar-days" aria-hidden="true"></span>
                <p class="portal-card-label">{{ $nextLesson ? 'Prochain cours' : 'Vos cours' }}</p>
            </div>
            @if ($hasFormation)
                @if ($nextLesson)
                    <h2>{{ $nextLesson->scheduled_at->translatedFormat('l j F, H\hi') }}</h2>
                    <p>{{ filled($nextLesson->notes) ? $nextLesson->notes : 'Expression orale ou écrite, sur Google Meet avec votre professeur.' }}</p>
                @else
                    <h2>{{ $lessonRemaining > 0 ? $lessonRemaining.' cours à planifier' : 'Aucun cours à planifier' }}</h2>
                    <p>Vos cours ont lieu sur Google Meet avec votre professeur.</p>
                @endif
                <p class="portal-lesson-plan">Mes cours de formation — {{ $formationEnrollment->plan?->name }}</p>
                <div class="dashboard-segments" role="img" aria-label="{{ $lessonUsed }} cours utilisés sur {{ $lessonTotal }}">
                    @for ($index = 0; $index < max($lessonTotal, 1); $index++)
                        <span @class(['is-used' => $index < $lessonUsed])></span>
                    @endfor
                </div>
                <p>Cours achetés {{ $lessonTotal }} · Cours restants {{ $lessonRemaining }}</p>
            @else
                <h2>Mes cours de formation</h2>
                <p>Consultez vos séances et les modalités de réservation.</p>
            @endif
            <a class="button button-outline portal-task-action" href="{{ route('member.lessons') }}">Voir mes cours<span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </article>
    </div>

    <section class="dashboard-levels" aria-labelledby="dashboard-levels-title">
        <div class="dashboard-section-head">
            <h2 id="dashboard-levels-title">Vos niveaux</h2>
            <div class="dashboard-objective">
                <span class="dashboard-objective-line" aria-hidden="true"></span>
                <span>Objectif NCLC {{ $targetNclc }}</span>
                <a class="text-link" href="{{ route('member.profile') }}">Voir mon profil</a>
            </div>
        </div>
        <div class="dashboard-level-grid">
            @foreach ($sections as $section => $icon)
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
                    <div class="portal-level-heading">
                        <span class="portal-tile-icon icon icon-{{ $icon }}" aria-hidden="true"></span>
                        <p class="dashboard-level-label">{{ $label }}</p>
                    </div>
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
