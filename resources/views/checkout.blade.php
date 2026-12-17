@extends('layouts.site')

@section('content')
    @include('partials.banner', ['intro' => 'Vérifiez le détail de votre forfait avant de finaliser votre inscription.'])

    <section class="section">
        <div class="container article-body">
            <div class="info-card">
                <h2>Récapitulatif du forfait</h2>
                <dl>
                    <dt>Forfait</dt><dd>{{ $plan->name }}</dd>
                    <dt>Prix</dt><dd>{{ $plan->formatted_price }}</dd>
                    <dt>Accès</dt><dd>{{ $plan->duration_label }}</dd>
                    @if ($plan->usage_limit)
                        <dt>Utilisations</dt><dd>{{ $plan->usage_limit }}</dd>
                    @endif
                </dl>
            </div>

            <h2>Ce forfait comprend</h2>
            <ul>
                @foreach (($plan->features ?? []) as $feature)
                    <li>{{ $feature }}</li>
                @endforeach
            </ul>

            <h2>Finaliser votre inscription</h2>
            <p>Le paiement est traité par Stripe. Votre accès s’active automatiquement dès la confirmation du paiement, sans intervention d’un conseiller.</p>

            @if ($errors->any())
                <div class="form-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            @auth
                <form method="POST" action="{{ route('checkout', $plan->slug) }}" class="section-action">
                    @csrf
                    <button class="button" type="submit">Payer {{ $plan->formatted_price }} avec Stripe</button>
                </form>
            @else
                <p>Connectez-vous ou créez un compte pour payer et retrouver vos tests.</p>
                <div class="button-row section-action">
                    <a class="button" href="{{ route('login') }}">Se connecter</a>
                    <a class="button button-outline" href="{{ route('registration') }}">Créer un compte</a>
                </div>
            @endauth

            <p class="section-action">Paiement sécurisé. Les conditions d’annulation sont précisées dans la <a class="text-link" href="{{ route('page', 'politique-de-retour') }}">politique de retour</a>.</p>
        </div>
    </section>
@endsection
