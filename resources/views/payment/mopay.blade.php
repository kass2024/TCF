@extends('layouts.site')

@section('body-class', 'figma-payment')
@section('compact-label', 'Mes paiements')
@section('compact-link', route('member.billing'))

@section('content')
    <section class="section">
        <div class="container payment-status-grid">
            <div>
                <span class="payment-status-mark {{ $payment->payment_status === 'paid' ? '' : 'is-pending' }}"><span class="icon icon-{{ $payment->payment_status === 'paid' ? 'check' : 'clock' }}" aria-hidden="true"></span></span>
                <h1>{{ $payment->payment_status === 'pending' ? 'Votre paiement est en cours' : 'Suivi du paiement Mobile Money' }}</h1>
                @if ($payment->payment_status === 'pending')
                    <div class="payment-status-links">
                        <article><strong>Validez sur votre téléphone</strong><p>Si votre opérateur vous invite à valider le paiement, confirmez-le directement sur votre téléphone.</p></article>
                        <article><strong>Vérifiez votre paiement</strong><p>Votre accès s’ouvre après confirmation.</p></article>
                    </div>
                    <form method="POST" action="{{ route('mopay.refresh', $payment) }}" class="section-action">
                        @csrf
                        <button class="button" type="submit">Vérifier le paiement</button>
                    </form>
                @endif
                <p class="section-action">Référence {{ $payment->paymentReference() }}</p>
                <a class="button button-outline section-action" href="{{ route('member.billing') }}">Voir mes paiements</a>
            </div>
            @include('payment.order-summary', ['order' => $payment])
        </div>
    </section>
@endsection
