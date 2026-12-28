@extends('layouts.site')

@php
    $beneficiary = $link->user;
    $plan = $link->plan;
    $active = $enrollment?->payment_status === 'paid' && $enrollment->isCurrentlyActive();
    $pending = $enrollment?->payment_status === 'pending';
    $isBeneficiary = auth()->check() && (int) auth()->id() === (int) $beneficiary->id;
@endphp

@section('body-class', 'figma-payment')
@section('compact-label', 'Retour à l’accueil')
@section('compact-link', route('home'))

@section('content')
    <section class="section">
        <div class="container payment-status-grid">
            <div>
                <span class="payment-status-mark {{ $active ? '' : ($pending ? 'is-pending' : 'is-failed') }}"><span class="icon icon-{{ $active ? 'check' : ($pending ? 'clock' : 'circle-alert') }}" aria-hidden="true"></span></span>
                @if ($active)
                    <h1>Paiement confirmé</h1>
                    <p>Le forfait <strong>{{ $plan->name }}</strong> est maintenant actif sur le compte de <strong>{{ $beneficiary->name }}</strong>. Cette personne peut se connecter à son espace pour commencer.</p>
                    <div class="button-row section-action">
                        @if ($isBeneficiary)
                            <a class="button" href="{{ route('dashboard') }}">Accéder à mon espace</a>
                        @else
                            <a class="button" href="{{ route('payment.link.show', ['token' => $link->token]) }}">Retour au lien</a>
                        @endif
                        <a class="button button-outline" href="{{ route('home') }}">Retour à l’accueil</a>
                        <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Nous contacter</a>
                    </div>
                @elseif ($pending)
                    <h1>Votre paiement est en cours</h1>
                    <p>Votre paiement pour <strong>{{ $beneficiary->name }}</strong> est en cours de confirmation. Le forfait <strong>{{ $plan->name }}</strong> s’ouvrira dès que la banque aura validé la transaction.</p>
                    <div class="button-row section-action">
                        <a class="button" href="{{ request()->fullUrl() }}">Vérifier le paiement</a>
                        <a class="button button-outline" href="{{ route('payment.link.show', ['token' => $link->token]) }}">Retour au lien</a>
                        <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Nous contacter</a>
                    </div>
                @else
                    <h1>Paiement non confirmé</h1>
                    <p>Le paiement pour le forfait <strong>{{ $plan->name }}</strong> de <strong>{{ $beneficiary->name }}</strong> n’a pas abouti pour le moment.</p>
                    <div class="button-row section-action">
                        <a class="button" href="{{ route('payment.link.show', ['token' => $link->token]) }}">Réessayer le paiement</a>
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
