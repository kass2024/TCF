<article class="member-card member-test">
    <span class="member-test-type"><span class="icon icon-{{ $test->skill === 'listening' ? 'headphones' : 'book-open' }}" aria-hidden="true"></span>{{ $test->skillLabel() }}</span>
    <h3>{{ $test->title }}</h3>
    <p>{{ $test->questions_count }} questions · {{ $test->duration_minutes }} min @if ($test->level) · {{ $test->level }} @endif</p>
    @if ($enrollment)
        <a class="text-link" href="{{ route('tests.show', $test->slug) }}">Commencer <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
    @elseif ($trialUrl = $test->trialUrl())
        <a class="text-link" href="{{ $trialUrl }}">Essai gratuit <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
    @else
        <a class="text-link" href="{{ route('member.plans') }}"><span class="icon icon-lock-keyhole" aria-hidden="true"></span>Forfait requis</a>
    @endif
</article>
