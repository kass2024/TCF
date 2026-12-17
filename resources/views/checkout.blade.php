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
            <p>Votre accès s’active dès la confirmation du paiement par le prestataire.</p>

            @if ($errors->any())
                <div class="form-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            @auth
                <form method="POST" action="{{ route('checkout', $plan->slug) }}" class="section-action">
                    @csrf
                    <button class="button" type="submit">Payer {{ $plan->formatted_price }} avec Stripe</button>
                </form>
                @if ($mopayQuote !== null)
                    <form method="POST" action="{{ route('mopay.start', $plan->slug) }}" class="section-action">
                        @csrf
                        <input type="hidden" name="quote_rwf" value="{{ $mopayQuote }}">
                        <div class="field">
                            <label for="mopay-phone">Numéro Mobile Money au Rwanda</label>
                            <input id="mopay-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07XXXXXXXX" required>
                        </div>
                        <button class="button button-outline">Payer {{ \App\Models\Enrollment::formatMoney($mopayQuote, 'RWF') }} avec MoPay</button>
                        <p><small><a class="text-link" href="https://www.exchangerate-api.com">Taux fourni par ExchangeRate-API</a></small></p>
                    </form>
                @endif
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
