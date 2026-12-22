@php
    $status = $testStatuses[$test->id] ?? 'todo';
    $statusLabel = match ($status) {
        'done' => 'Terminé',
        'in_progress' => 'En cours',
        default => 'À faire',
    };
    $attemptId = $attemptIds[$test->id] ?? null;
@endphp
<article @class(['member-card', 'member-test', 'is-'.$status])>
    <div class="member-test-top">
        <span class="member-test-type"><span class="icon icon-{{ $test->skill === 'listening' ? 'headphones' : 'book-open' }}" aria-hidden="true"></span>{{ $test->skillLabel() }}</span>
        <span class="member-test-status">{{ $statusLabel }}</span>
    </div>
    <h3>{{ $test->title }}</h3>
    <p>{{ ! $enrollment && $test->trialUrl() ? min((int) $test->questions_count, \App\Support\FreeTrial::QUESTION_LIMIT) : $test->questions_count }} questions · {{ $test->duration_minutes }} min @if ($test->level) · {{ $test->level }} @endif</p>
    @if ($enrollment)
        @if ($status === 'done' && $attemptId)
            <a class="text-link" href="{{ route('member.result', $attemptId) }}">Voir le résultat <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        @else
            <a class="text-link" href="{{ route('tests.show', $test->slug) }}">{{ $status === 'in_progress' ? 'Reprendre' : 'Commencer' }} <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        @endif
    @elseif ($trialUrl = $test->trialUrl())
        <a class="text-link" href="{{ $trialUrl }}">Essai gratuit <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
    @else
        <a class="text-link" href="{{ route('member.plans') }}"><span class="icon icon-lock-keyhole" aria-hidden="true"></span>Forfait requis</a>
    @endif
</article>
