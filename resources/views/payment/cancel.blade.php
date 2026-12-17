@extends('layouts.site')

@section('content')
    <section class="section">
        <div class="container article-body">
            <p class="eyebrow">Paiement</p>
            <h1>Paiement annulé.</h1>
            <p class="lead">Aucun montant n’a été débité. Vous pouvez reprendre votre inscription quand vous le souhaitez.</p>
            <div class="button-row section-action">
                <a class="button" href="{{ route('dashboard') }}">Retour à mon espace</a>
                <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Contacter un conseiller</a>
            </div>
        </div>
    </section>
@endsection
