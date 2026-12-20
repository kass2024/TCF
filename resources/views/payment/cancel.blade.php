@extends('layouts.site')

@section('body-class', 'figma-payment')
@section('compact-label', 'Retour aux forfaits')
@section('compact-link', route('home', ['vue' => 'tarifs']))

@section('content')
    <section class="section">
        <div class="container payment-status-grid">
            <div>
                <span class="payment-status-mark is-failed"><span class="icon icon-x" aria-hidden="true"></span></span>
                <h1>Paiement interrompu</h1>
                <p>Vous avez quitté la page de paiement. Consultez l’historique de votre compte pour connaître son statut.</p>
                <div class="button-row section-action">
                    <a class="button" href="{{ route('member.billing') }}">Voir mes paiements</a>
                    <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Nous contacter</a>
                </div>
                <div class="payment-status-links">
                    <article><strong>Si le montant a été débité</strong><p>Vérifiez le statut ou contactez-nous avant de payer une seconde fois.</p></article>
                </div>
            </div>
        </div>
    </section>
@endsection
