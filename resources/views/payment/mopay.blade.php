@extends('layouts.site')

@section('content')
    @include('partials.banner')
    <section class="section">
        <div class="container article-body">
            <div class="info-card">
                <h2>{{ $payment->plan->name }}</h2>
                <p>{{ \App\Models\Enrollment::formatMoney($payment->payment_amount_minor, $payment->payment_currency) }} · {{ \App\Models\Enrollment::PAYMENT_STATUSES[$payment->payment_status] }}</p>
                <p>Référence {{ $payment->paymentReference() }}</p>
            </div>
            @if ($payment->payment_status === 'pending')
                <p class="section-action">Si votre opérateur vous invite à valider le paiement, confirmez-le directement sur votre téléphone.</p>
                <form method="POST" action="{{ route('mopay.refresh', $payment) }}" class="section-action">
                    @csrf
                    <button class="button">Vérifier le paiement</button>
                </form>
            @endif
            <a class="button button-outline section-action" href="{{ route('member.billing') }}">Voir mes paiements</a>
        </div>
    </section>
@endsection
