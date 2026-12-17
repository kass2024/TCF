@extends('layouts.site')

@section('content')
    <section class="section">
        <div class="container article-body">
            <p class="eyebrow">Paiement</p>
            <h1>Merci pour votre inscription.</h1>

            @if ($enrollment !== null && $enrollment->isCurrentlyActive())
                <p class="lead">Votre forfait <strong>{{ $enrollment->plan->name }}</strong> est actif. Vous pouvez commencer vos tests dès maintenant.</p>
                <div class="info-card">
                    <h2>Votre accès</h2>
                    <dl>
                        <dt>Forfait</dt><dd>{{ $enrollment->plan->name }}</dd>
                        <dt>Statut</dt><dd>Actif</dd>
                        <dt>Accès jusqu’au</dt><dd>{{ $enrollment->expires_at?->translatedFormat('j F Y') ?? 'Sans limite' }}</dd>
                    </dl>
                </div>
                <div class="button-row section-action">
                    <a class="button" href="{{ route('dashboard') }}">Accéder à mes tests</a>
                </div>
            @elseif ($enrollment !== null)
                <p class="lead">Votre paiement est en cours de confirmation. Cette page se met à jour automatiquement dès que Stripe confirme la transaction.</p>
                <div class="button-row section-action">
                    <a class="button" href="{{ route('dashboard') }}">Retour à mon espace</a>
                </div>
            @else
                <p class="lead">Nous n’avons pas retrouvé cette inscription. Si vous venez de payer, vérifiez votre espace dans quelques instants.</p>
                <div class="button-row section-action">
                    <a class="button" href="{{ route('dashboard') }}">Retour à mon espace</a>
                </div>
            @endif
        </div>
    </section>
@endsection
