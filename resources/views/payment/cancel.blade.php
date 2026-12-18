@extends('layouts.site')

@section('content')
    <section class="section">
        <div class="container article-body">
            <p class="eyebrow">Paiement</p>
            <h1>Paiement interrompu</h1>
            <p class="lead">Vous avez quitté la page de paiement. Consultez l’historique de votre compte pour connaître son statut.</p>
            <div class="button-row section-action">
                <a class="button" href="{{ route('member.billing') }}">Voir mes paiements</a>
                <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Contacter un conseiller</a>
            </div>
        </div>
    </section>
@endsection
