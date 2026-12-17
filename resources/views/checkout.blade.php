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

            <h2>Choisissez votre mode de paiement</h2>
            <p>Le paiement confirmé ouvre l’accès aux séries incluses pendant la durée du forfait.</p>

            @if ($errors->any())
                <div class="form-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <div class="checkout-methods">
                <section class="info-card checkout-method" aria-labelledby="stripe-method">
                    <h3 id="stripe-method">Stripe</h3>
                    <p>Carte bancaire · {{ $plan->formatted_price }}</p>
                    @auth
                        <form method="POST" action="{{ route('checkout', $plan->slug) }}">
                            @csrf
                            <button class="button" type="submit">Payer avec Stripe</button>
                        </form>
                    @endauth
                </section>

                <section class="info-card checkout-method" aria-labelledby="mopay-method">
                    <h3 id="mopay-method">MoPay</h3>
                    <p>Mobile Money au Rwanda · paiement en RWF</p>
                    @if (! $mopayAvailable)
                        <p class="field-help">MoPay est temporairement indisponible.</p>
                    @elseif (auth()->check())
                        @if ($mopayQuote === null)
                            <p class="field-help">Le taux CAD vers RWF est temporairement indisponible.</p>
                        @else
                            <form method="POST" action="{{ route('mopay.start', $plan->slug) }}">
                                @csrf
                                <input type="hidden" name="quote_rwf" value="{{ $mopayQuote }}">
                                <div class="field">
                                    <label for="mopay-phone">Votre numéro Mobile Money</label>
                                    <input id="mopay-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07XXXXXXXX" value="{{ old('phone') }}" maxlength="30" required>
                                </div>
                                <button class="button" type="submit">Payer {{ \App\Models\Enrollment::formatMoney($mopayQuote, 'RWF') }} avec MoPay</button>
                                <small><a class="text-link" href="https://www.exchangerate-api.com">Taux fourni par ExchangeRate-API</a></small>
                            </form>
                        @endif
                    @endif
                </section>
            </div>

            @guest
                <p>Connectez-vous ou créez un compte pour payer et retrouver vos tests.</p>
                <div class="button-row section-action">
                    <a class="button" href="{{ route('login') }}">Se connecter</a>
                    <a class="button button-outline" href="{{ route('registration') }}">Créer un compte</a>
                </div>
            @endguest

            <p class="section-action">Les conditions d’annulation sont précisées dans la <a class="text-link" href="{{ route('page', 'politique-de-retour') }}">politique de retour</a>.</p>
        </div>
    </section>
@endsection
