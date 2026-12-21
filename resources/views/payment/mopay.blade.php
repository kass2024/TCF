@extends('layouts.site')

@php
    $pending = $payment->payment_status === 'pending';
    $paid = $payment->payment_status === 'paid';
    $refused = in_array($payment->payment_status, ['failed', 'cancelled'], true);
@endphp

@section('body-class', 'figma-payment')
@section('compact-label', 'Mes paiements')
@section('compact-link', route('member.billing'))

@section('content')
    <section class="section">
        <div class="container payment-status-grid">
            <div @if ($pending) data-payment-wait
                data-status-url="{{ route('mopay.status', $payment) }}"
                data-page-url="{{ route('mopay.payment', $payment) }}"
                data-success-url="{{ route('mopay.payment', $payment) }}"
            @endif>
                <span class="payment-status-mark {{ $paid ? '' : ($pending ? 'is-pending' : 'is-failed') }}">
                    <span class="icon icon-{{ $paid ? 'check' : ($pending ? 'clock' : 'circle-alert') }}" aria-hidden="true"></span>
                </span>

                @if ($pending)
                    <h1>Votre paiement est en cours</h1>

                    <div class="payment-wait" role="status">
                        <div class="payment-wait-heading">
                            <strong data-wait-message>Nous attendons la confirmation de votre paiement</strong>
                            <span class="payment-wait-time" data-wait-time aria-hidden="true">0:00</span>
                        </div>
                        <div class="payment-wait-track" role="progressbar" aria-label="Attente de la confirmation du paiement" aria-valuemin="0" aria-valuemax="100" aria-valuenow="8" data-wait-progress>
                            <span class="payment-wait-bar" data-wait-bar style="width: 8%"></span>
                        </div>
                        <ol class="payment-wait-steps">
                            <li class="is-done" data-wait-step="0"><span aria-hidden="true"></span>Demande envoyée</li>
                            <li class="is-current" data-wait-step="1"><span aria-hidden="true"></span>Validation sur votre téléphone</li>
                            <li data-wait-step="2"><span aria-hidden="true"></span>Confirmation du paiement</li>
                        </ol>
                        <p class="payment-wait-note">Cette page vérifie automatiquement le paiement. Vous pouvez la laisser ouverte pendant que vous validez la demande sur votre téléphone.</p>
                    </div>

                    <div class="payment-status-links">
                        <article><strong>Validez sur votre téléphone</strong><p>Si votre opérateur vous invite à valider le paiement, confirmez-le directement sur votre téléphone.</p></article>
                        <article><strong>Vérifiez votre paiement</strong><p>Votre accès s’ouvre après confirmation.</p></article>
                    </div>
                    <form method="POST" action="{{ route('mopay.refresh', $payment) }}" class="section-action">
                        @csrf
                        <button class="button" type="submit">Vérifier le paiement</button>
                    </form>
                @elseif ($paid)
                    <h1>Votre paiement est confirmé</h1>
                    <p>Le paiement Mobile Money est confirmé. Votre forfait <strong>{{ $payment->plan->name }}</strong> est actif.</p>
                    <div class="button-row section-action">
                        <a class="button" href="{{ route('dashboard') }}">Accéder à mon espace</a>
                    </div>
                @elseif ($refused)
                    <h1>{{ $payment->payment_status === 'cancelled' ? 'Le paiement a été annulé' : 'Le paiement a été refusé' }}</h1>
                    <p>{{ $payment->payment_status === 'cancelled'
                        ? 'Ce paiement Mobile Money a été annulé. Votre accès n’a pas été ouvert.'
                        : 'Ce paiement Mobile Money n’a pas abouti. L’attente est terminée et votre accès n’a pas été ouvert. Vous pouvez réessayer pour recevoir une nouvelle demande sur votre téléphone.' }}</p>
                    <div class="button-row section-action">
                        <a class="button" href="{{ route('forfait', $payment->plan->slug) }}">Réessayer le paiement</a>
                        <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Nous contacter</a>
                    </div>
                @else
                    <h1>Suivi du paiement Mobile Money</h1>
                    <p>Statut du paiement : {{ \App\Models\Enrollment::PAYMENT_STATUSES[$payment->payment_status] ?? 'À vérifier' }}.</p>
                @endif

                <p class="section-action">Référence {{ $payment->paymentReference() }}</p>
                <a class="button button-outline section-action" href="{{ route('member.billing') }}">Voir mes paiements</a>
            </div>
            @include('payment.order-summary', ['order' => $payment])
        </div>
    </section>
@endsection
