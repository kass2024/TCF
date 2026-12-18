@extends('layouts.site')

@section('content')
    @include('partials.banner')

    <div class="checkout-section">
        <div class="container checkout-layout">
            <section class="checkout-summary" aria-labelledby="checkout-summary-title">
                <h2 class="checkout-heading" id="checkout-summary-title">
                    <span class="icon icon-clipboard-list" aria-hidden="true"></span>
                    Récapitulatif du forfait
                </h2>
                <dl class="checkout-facts">
                    <div class="checkout-fact">
                        <dt><span class="icon icon-layers" aria-hidden="true"></span>Forfait</dt>
                        <dd>{{ $plan->name }}</dd>
                    </div>
                    <div class="checkout-fact">
                        <dt><span class="icon icon-tag" aria-hidden="true"></span>Prix</dt>
                        <dd>{{ $plan->formatted_price }}</dd>
                    </div>
                    <div class="checkout-fact">
                        <dt><span class="icon icon-calendar-days" aria-hidden="true"></span>Accès</dt>
                        <dd>{{ $plan->duration_label }}</dd>
                    </div>
                    @if ($plan->usage_limit)
                        <div class="checkout-fact">
                            <dt><span class="icon icon-ticket-check" aria-hidden="true"></span>Utilisations</dt>
                            <dd>{{ $plan->usage_limit }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if (! empty($plan->features))
                <section aria-labelledby="checkout-features-title">
                    <h2 class="checkout-heading" id="checkout-features-title">
                        <span class="icon icon-book-open" aria-hidden="true"></span>
                        Ce forfait comprend
                    </h2>
                    <ul class="checkout-features" role="list">
                        @foreach ($plan->features as $feature)
                            <li><span class="icon icon-check" aria-hidden="true"></span>{{ $feature }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section aria-labelledby="checkout-payment-title">
                <h2 class="checkout-heading" id="checkout-payment-title">
                    <span class="icon icon-credit-card" aria-hidden="true"></span>
                    Choisissez votre mode de paiement
                </h2>
                <p class="checkout-description">Le paiement confirmé ouvre l’accès à toutes les séries publiées pendant la durée du forfait.</p>

                @if ($errors->any())
                    <div class="form-alert checkout-description" role="alert">{{ $errors->first() }}</div>
                @endif

                <div class="checkout-methods">
                    <section class="checkout-method checkout-method-stripe" aria-labelledby="stripe-method">
                        <div class="checkout-method-heading">
                            <span class="icon icon-credit-card checkout-method-icon" aria-hidden="true"></span>
                            <div>
                                <h3 id="stripe-method">Stripe</h3>
                                <p>Carte bancaire · {{ $plan->formatted_price }}</p>
                            </div>
                        </div>
                        @auth
                            <form method="POST" action="{{ route('checkout', $plan->slug) }}">
                                @csrf
                                <button class="button" type="submit">Payer avec Stripe <span class="icon icon-arrow-right" aria-hidden="true"></span></button>
                            </form>
                        @endauth
                    </section>

                    <section class="checkout-method checkout-method-mopay" aria-labelledby="mopay-method">
                        <div class="checkout-method-heading">
                            <span class="icon icon-smartphone-nfc checkout-method-icon" aria-hidden="true"></span>
                            <div>
                                <h3 id="mopay-method">MoPay</h3>
                                <p>Mobile Money au Rwanda · paiement en RWF</p>
                            </div>
                        </div>
                        @if (! $mopayAvailable || (auth()->check() && $mopayQuote === null))
                            <p class="checkout-method-status">
                                <span class="icon icon-info" aria-hidden="true"></span>
                                {{ ! $mopayAvailable ? 'MoPay est temporairement indisponible.' : 'Le taux CAD vers RWF est temporairement indisponible.' }}
                            </p>
                        @elseif (auth()->check())
                            <form method="POST" action="{{ route('mopay.start', $plan->slug) }}">
                                @csrf
                                <input type="hidden" name="quote_rwf" value="{{ $mopayQuote }}">
                                <div class="field">
                                    <label for="mopay-phone">Votre numéro Mobile Money</label>
                                    <input id="mopay-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07XXXXXXXX" value="{{ old('phone') }}" maxlength="30" required>
                                </div>
                                <button class="button" type="submit">Payer {{ \App\Models\Enrollment::formatMoney($mopayQuote, 'RWF') }} avec MoPay <span class="icon icon-arrow-right" aria-hidden="true"></span></button>
                                <small><a class="text-link" href="https://www.exchangerate-api.com">Taux fourni par ExchangeRate-API</a></small>
                            </form>
                        @endif
                    </section>
                </div>

                @guest
                    <div class="checkout-account">
                        <p class="checkout-note">
                            <span class="icon icon-user-round" aria-hidden="true"></span>
                            Connectez-vous ou créez un compte pour payer et retrouver vos tests.
                        </p>
                        <div class="button-row">
                            <a class="button" href="{{ route('login') }}"><span class="icon icon-log-in" aria-hidden="true"></span>Se connecter</a>
                            <a class="button button-outline" href="{{ route('registration') }}"><span class="icon icon-user-round-plus" aria-hidden="true"></span>Créer un compte</a>
                        </div>
                    </div>
                @endguest
            </section>

            <p class="checkout-note checkout-policy">
                <span class="icon icon-info" aria-hidden="true"></span>
                <span>Les conditions d’annulation sont précisées dans la <a href="{{ route('page', 'politique-de-retour') }}">politique de retour</a>.</span>
            </p>
        </div>
    </div>
@endsection
