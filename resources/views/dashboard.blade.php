@extends('layouts.member')

@section('content')
    <header class="member-heading">
        <div>
            <h1>Bonjour {{ $user->name }}</h1>
            <p>Retrouvez votre préparation et suivez vos progrès.</p>
        </div>
        @if ($user->active_device)<span class="member-device"><span class="icon icon-user-round" aria-hidden="true"></span>{{ $user->active_device }}</span>@endif
    </header>

    @include('member.current-plan')

    @if ($pending)
        <aside class="member-pending">
            <div><strong>Paiement en attente</strong><p>{{ $pending->plan->name }} · {{ \App\Models\Enrollment::formatMoney($pending->payment_amount_minor ?? $pending->amount_cents, $pending->payment_currency ?? $pending->currency) }}</p></div>
            <a class="text-link" href="{{ route('member.billing') }}">Suivre le paiement <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </aside>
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
