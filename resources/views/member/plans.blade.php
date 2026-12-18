@extends('layouts.member')

@section('content')
    <header class="member-heading">
        <div><h1>Mon forfait</h1><p>Gérez votre accès et choisissez la formule qui vous convient.</p></div>
        <a class="button button-outline" href="{{ route('member.billing') }}"><span class="icon icon-receipt-text" aria-hidden="true"></span>Voir mes paiements</a>
    </header>
    @include('member.current-plan')

    @if ($pending)
        <aside class="member-pending">
            <div><strong>Paiement en attente</strong><p>{{ $pending->plan->name }} à {{ \App\Models\Enrollment::formatMoney($pending->payment_amount_minor ?? $pending->amount_cents, $pending->payment_currency ?? $pending->currency) }}</p></div>
            <a class="text-link" href="{{ route('member.billing') }}">Suivre le paiement <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
        </aside>
    @endif

    @if ($enrollment)
        <p class="member-plan-terms">Le forfait supérieur est facturé au prix affiché et démarre après confirmation de son paiement. Votre forfait précédent reste valable jusqu’à son échéance.</p>
    @endif

    @forelse ($plans as $group => $offers)
        <section class="member-section">
            <div class="member-section-heading"><h2>{{ $enrollment ? 'Mettre à niveau' : 'Choisir un forfait' }} — {{ config('tcf.groups.'.$group.'.title', 'Forfaits disponibles') }}</h2></div>
            <div class="member-offer-grid">
                @foreach ($offers as $plan)
                    <article class="member-card member-offer">
                        <h3>{{ $plan->name }}</h3>
                        <p class="member-offer-price">{{ $plan->formatted_price }} <small>{{ strtoupper($plan->currency) }} · {{ $plan->accessDurationLabel() }}</small></p>
                        <ul role="list">
                            @foreach ($plan->features ?? [] as $feature)
                                <li><span class="icon icon-check" aria-hidden="true"></span>{{ $feature }}</li>
                            @endforeach
                        </ul>
                        <a class="button" href="{{ route('forfait', $plan->slug) }}">{{ $enrollment ? 'Mettre à niveau — Payer '.$plan->formatted_price : 'Choisir le paiement' }}</a>
                    </article>
                @endforeach
            </div>
        </section>
    @empty
        <div class="member-card member-section"><p>{{ $enrollment ? 'Aucun forfait supérieur n’est disponible actuellement.' : 'Aucun forfait n’est disponible actuellement.' }}</p></div>
    @endforelse
@endsection
