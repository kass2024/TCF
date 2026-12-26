@extends('layouts.site')

@php
    $active = $enrollment?->payment_status === 'paid' && $enrollment->isCurrentlyActive();
    $pending = $enrollment?->payment_status === 'pending';
@endphp

@section('body-class', 'figma-payment')
@section('compact-label', $active ? 'Mon espace' : 'Retour aux forfaits')
@section('compact-link', $active ? route('dashboard') : route('home', ['vue' => 'tarifs']))

@section('content')
    <section class="section">
        <div class="container payment-status-grid">
            <div>
                <span class="payment-status-mark {{ $active ? '' : ($pending ? 'is-pending' : 'is-failed') }}"><span class="icon icon-{{ $active ? 'check' : ($pending ? 'clock' : 'circle-alert') }}" aria-hidden="true"></span></span>
                @if ($active)
                    <h1>Votre accès est ouvert</h1>
                    <p>Le paiement est confirmé. Votre forfait <strong>{{ $enrollment->plan->name }}</strong> est actif.</p>
                    <div class="button-row section-action">
                        <a class="button" href="{{ route('dashboard') }}">Accéder à mon espace</a>
                        @if ($enrollment->isInvoiceEligible())
                            <a class="button button-outline" href="{{ route('member.invoices.preview', $enrollment) }}" target="_blank" rel="noopener">Aperçu de la facture</a>
                            <a class="button button-outline" href="{{ route('member.invoices.download', $enrollment) }}">Télécharger la facture PDF</a>
                        @endif
                        <a class="button button-outline" href="{{ route('page', 'expression-ecrite') }}">Voir les sujets récents</a>
                    </div>
                    <div class="payment-status-links">
                        <h2>Par où commencer</h2>
                        <a href="{{ route('member.tests') }}"><strong>Passez un premier test</strong><p>Retrouvez les tests de compréhension orale et écrite.</p></a>
                        <a href="{{ route('page', 'expression-ecrite') }}"><strong>Préparez vos expressions</strong><p>Retrouvez les sujets récents classés par mois.</p></a>
                        @if ($enrollment->plan->isFormation())
                            <a href="{{ route('member.lessons') }}"><strong>Planifiez vos cours</strong><p>Consultez vos cours et les prochaines séances.</p></a>
                        @endif
                    </div>
                @elseif ($pending)
                    <h1>Votre paiement est en cours</h1>
                    <p>Votre accès s’ouvre dès que le paiement est confirmé.</p>
                    <div class="payment-status-links">
                        <article><strong>1. Validez si on vous le demande</strong><p>Suivez les instructions de votre établissement bancaire.</p></article>
                        <article><strong>2. Nous recevons la confirmation</strong><p>La transaction sera mise à jour dès réception.</p></article>
                        <article><strong>3. Votre accès s’ouvre</strong><p>Vous pourrez vérifier votre accès dans votre compte.</p></article>
                    </div>
                    <div class="button-row section-action">
                        @if ($enrollment->payment_provider === 'dodo' && $enrollment->provider_reference)
                            <a class="button" href="{{ route('payment.success', ['payment_id' => $enrollment->provider_reference]) }}">Vérifier le paiement</a>
                        @elseif ($enrollment->payment_provider === 'stripe' && $enrollment->stripe_checkout_session_id)
                            <a class="button" href="{{ route('payment.success', ['session_id' => $enrollment->stripe_checkout_session_id]) }}">Vérifier le paiement</a>
                        @endif
                        <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Nous contacter</a>
                    </div>
                @else
                    <h1>{{ $enrollment ? 'Le paiement n’a pas abouti' : 'Paiement introuvable' }}</h1>
                    @if ($enrollment)
                        <p>Statut du paiement : {{ \App\Models\Enrollment::PAYMENT_STATUSES[$enrollment->payment_status] ?? 'À vérifier' }}.</p>
                    @else
                        <p>Consultez l’historique de votre compte pour retrouver votre inscription.</p>
                    @endif
                    <div class="button-row section-action">
                        <a class="button" href="{{ route('member.billing') }}">Voir mes paiements</a>
                        <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Nous contacter</a>
                    </div>
                @endif
            </div>
            @if ($enrollment)
                @include('payment.order-summary', ['order' => $enrollment])
            @endif
        </div>
    </section>
@endsection
