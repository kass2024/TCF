@extends('layouts.member')

@section('content')
    <header class="member-heading">
        <div>
            <h1>Bonjour {{ $user->name }}</h1>
            <p>Retrouvez votre préparation et suivez vos progrès.</p>
        </div>
        @if ($user->active_device)<span class="member-device"><span class="icon icon-user-round" aria-hidden="true"></span>{{ $user->active_device }}</span>@endif
    </header>

    @php
        $inProgress = $recent->firstWhere('status', \App\Models\Attempt::STATUS_IN_PROGRESS);
    @endphp
    <div class="dashboard-priority">
        @if ($inProgress && $inProgress->test && $enrollment)
            <article class="member-card dashboard-resume">
                <p>Test en cours</p>
                <h2>{{ $inProgress->test->title }}</h2>
                <a class="button button-white" href="{{ route('tests.show', $inProgress->test->slug) }}">Reprendre le test</a>
            </article>
        @else
            <article class="member-card dashboard-resume">
                <p>Votre préparation</p>
                <h2>{{ $stats['attempts'] ? 'Continuez votre entraînement' : 'Passez votre premier test' }}</h2>
                <p>Entraînez-vous en compréhension orale et écrite, à votre rythme.</p>
                <a class="button button-white" href="{{ route('member.tests') }}">Voir les tests</a>
            </article>
        @endif
        @include('member.current-plan')
    </div>

    @if ($formationEnrollment)
        @php
            $courseTotal = $formationLessons->totalFor($formationEnrollment);
            $courseRemaining = $formationLessons->remainingFor($formationEnrollment);
        @endphp
        <section class="member-card member-section" aria-labelledby="formation-course-title">
            <div class="member-section-heading">
                <div>
                    <h2 id="formation-course-title">Mes cours de formation — {{ $formationEnrollment->plan?->name }}</h2>
                    <p>Forfait acheté le {{ ($formationEnrollment->paid_at ?? $formationEnrollment->created_at)?->translatedFormat('j F Y') }}</p>
                </div>
                <a class="text-link" href="{{ route('member.lessons') }}">Voir l’historique des cours <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
            </div>
            <div class="member-metrics">
                <div class="member-mini"><span>Cours achetés</span><strong>{{ $courseTotal }}</strong></div>
                <div class="member-mini"><span>Cours restants</span><strong>{{ $courseRemaining }}</strong></div>
                <div class="member-mini"><span>Valable jusqu’au</span><strong>{{ $formationEnrollment->expires_at?->translatedFormat('j M Y') ?? '—' }}</strong></div>
            </div>
            @if ($formationEnrollment->lessonSessions->isNotEmpty())
                <ul class="member-lesson-list">
                    @foreach ($formationEnrollment->lessonSessions->take(3) as $lesson)
                        <li><span>{{ $lesson->scheduled_at?->translatedFormat('j M Y, H:i') ?? 'Date à définir' }}</span><span class="badge {{ $lesson->status === 'completed' ? 'badge-success' : 'badge-warning' }}">{{ $lesson->statusLabel() }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    <section class="member-metrics" aria-label="Progression">
        <div class="member-card member-metric"><span><span class="icon icon-clipboard-list" aria-hidden="true"></span>Tests terminés</span><strong>{{ $stats['attempts'] }}</strong></div>
        <div class="member-card member-metric"><span><span class="icon icon-activity" aria-hidden="true"></span>Moyenne</span><strong>{{ $stats['average'] !== null ? $stats['average'].' %' : '—' }}</strong></div>
        <div class="member-card member-metric"><span><span class="icon icon-target" aria-hidden="true"></span>Meilleur score</span><strong>{{ $stats['best'] !== null ? $stats['best'].' %' : '—' }}</strong></div>
    </section>

    <section class="member-section">
        <div class="member-section-heading">
            <h2>Banque de tests</h2>
            <a class="text-link" href="{{ route('member.tests') }}">Voir les {{ $testCount }} séries <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </div>
        @if ($tests->isEmpty())
            <p>Aucune série disponible pour votre accès.</p>
        @else
            <div class="member-test-grid">
                @foreach ($tests as $test)
                    @include('member.test-card')
                @endforeach
            </div>
        @endif
    </section>

    <section class="member-section">
        <div class="member-section-heading"><h2>Activité récente</h2><a class="text-link" href="{{ route('member.results') }}">Tous mes résultats <span class="icon icon-arrow-right" aria-hidden="true"></span></a></div>
        @include('member.attempt-table', ['attempts' => $recent])
    </section>
@endsection
