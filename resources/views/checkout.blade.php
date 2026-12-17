@extends('layouts.site')

@section('content')
    @include('partials.banner')
    <section class="section">
        <div class="container article-body">
            <div class="info-card">
                <h2>Récapitulatif du forfait</h2>
                <dl>
                    <dt>Forfait</dt><dd>{{ $plan['name'] }}</dd>
                    <dt>Prix affiché</dt><dd>{{ $plan['price'] }} $</dd>
                    <dt>Accès</dt><dd>{{ $plan['duration'] }}</dd>
                    @isset($plan['sessions'])
                        <dt>Séances</dt><dd>{{ $plan['sessions'] }}</dd>
                    @endisset
                </dl>
                <p class="section-action">Aperçu local. Aucun paiement ni abonnement ne sera effectué.</p>
            </div>
            <div class="button-row section-action">
                <a class="button" href="{{ route('page', 'page-formation') }}#{{ $groupId }}">Comparer les forfaits</a>
                <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Poser une question</a>
            </div>
        </div>
    </section>
@endsection
