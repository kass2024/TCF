@extends('layouts.site')

@section('content')
    <section class="section">
        <div class="container article-body">
            <h1>Suivi du paiement Stripe</h1>

            @if ($enrollment?->payment_status === 'paid' && $enrollment->isCurrentlyActive())
                <p class="lead">Le paiement est confirmé et votre forfait <strong>{{ $enrollment->plan->name }}</strong> est actif.</p>
                <div class="info-card">
                    <h2>Votre accès</h2>
                    <dl>
                        <dt>Forfait</dt><dd>{{ $enrollment->plan->name }}</dd>
                        <dt>Accès jusqu’au</dt><dd>{{ $enrollment->expires_at?->translatedFormat('j F Y') ?? 'Sans limite' }}</dd>
                    </dl>
                </div>
            @elseif ($enrollment?->payment_status === 'pending')
                <p class="lead">Votre paiement est en cours de confirmation.</p>
                <a class="button" href="{{ route('payment.success', ['session_id' => $enrollment->stripe_checkout_session_id]) }}">Vérifier le paiement</a>
            @elseif ($enrollment !== null)
                <p class="lead">Statut du paiement : {{ \App\Models\Enrollment::PAYMENT_STATUSES[$enrollment->payment_status] ?? 'À vérifier' }}.</p>
            @else
                <p class="lead">Cette inscription est introuvable dans votre compte.</p>
            @endif

            <div class="button-row section-action">
                <a class="button button-outline" href="{{ route('member.billing') }}">Voir mes paiements</a>
                <a class="text-link" href="{{ route('dashboard') }}">Retour à mon espace</a>
            </div>
        </div>
    </section>
@endsection
