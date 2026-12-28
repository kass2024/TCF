@extends('layouts.site')

@php
    $member = auth()->user();
    $dodoEnabled = (bool) ($dodoEnabled ?? false);
    $cardAvailable = $dodoEnabled ? (bool) ($dodoAvailable ?? false) : (bool) ($stripeAvailable ?? false);
    $mopayVisible = (bool) ($mopayVisible ?? false);
    $mopayReady = ($mopayAvailable ?? false) && (! auth()->check() || $mopayQuote !== null);
    $planSummary = $plan->isFormation() && $plan->lessons_count
        ? $plan->lessons_count.' cours particuliers · '.$plan->accessDurationLabel()
        : ($plan->group_key === 'simulateur' ? 'Simulateur d’expression' : 'Entraînement complet').' · '.$plan->accessDurationLabel();
    $durationLine = $plan->duration_days > 0
        ? 'Votre accès de '.$plan->accessDurationLabel().' s’ouvre après confirmation du paiement.'
        : 'Votre accès s’ouvre après confirmation du paiement.';
    $features = $plan->features ?? [];
    $checkIcon = asset('media/design/checkout-check.svg');
    $chevronIcon = asset('media/design/checkout-chevron.svg');
    $changePlanUrl = $member ? route('member.plans') : route('home', ['vue' => 'tarifs']);
    $paymentMethods = [
        'Cartes bancaires (Visa, Mastercard, Amex, Discover, JCB, UnionPay)',
        'Cartes de débit',
        'Interac',
        'Apple Pay',
        'Google Pay',
        'Link',
        'Amazon Pay',
        'Cash App Pay',
        'ACH Direct Debit',
        'Klarna',
        'Afterpay',
        'Virements SEPA',
        'iDEAL | Wero',
        'Bancontact',
        'EPS',
        'Multibanco',
        'MB WAY',
        'BLIK',
        'Przelewy24',
        'UPI',
        'RuPay',
        'OXXO',
        'Samsung Pay',
        'Satispay',
        'PAYCO',
        'Naver Pay',
        'Kakao Pay',
        'RevolutPay',
        'Billie',
        'Pix',
        'WeChat Pay',
        'GCash',
        'Alipay HK',
        'FPS',
        'Touch \'n Go',
        'Mobile Money (MoMo)',
        'Virement bancaire instantané',
        'EFT',
        'Mifinity',
    ];
@endphp

@section('body-class', 'figma-checkout')
@section('compact-label', 'Retour aux forfaits')
@section('compact-label-mobile', 'Les forfaits')
@section('compact-link', route('home', ['vue' => 'tarifs']))

@section('content')
    <div class="pm-page">
        <div class="pm-container">
            <div class="pm-grid">
                <section class="pm-main" aria-labelledby="pm-title">
                    <h1 id="pm-title">{{ auth()->check() ? 'Finalisez votre paiement' : 'Connectez-vous pour payer' }}</h1>

                    @auth
                        <div class="pm-account">
                            <div class="pm-account-text">
                                <span>Votre compte</span>
                                <strong>{{ auth()->user()->email }}</strong>
                            </div>
                            <a href="{{ route('member.billing') }}">Changer</a>
                        </div>
                    @endauth

                    @guest
                        <div class="pm-guest">
                            <p>Votre compte vous permet de payer et de retrouver vos tests.</p>
                            <div class="pm-guest-actions">
                                <a class="pm-btn pm-btn-primary" href="{{ route('registration') }}">Créer un compte</a>
                                <a class="pm-btn pm-btn-outline" href="{{ route('login') }}">Se connecter</a>
                            </div>
                        </div>
                    @endguest

                    @if ($errors->any())
                        <div class="pm-alert" role="alert">{{ $errors->first() }}</div>
                    @endif

                    @auth
                        <section class="pm-methods pm-promo" aria-labelledby="pm-promo-title">
                            <h2 id="pm-promo-title">Vous avez un code promo ?</h2>
                            <p>Activez ce forfait gratuitement avec un code à usage unique fourni par notre équipe.</p>
                            <form method="POST" action="{{ route('checkout.promo', $plan->slug) }}" class="pm-mopay-form">
                                @csrf
                                <label class="pm-field">
                                    <span>Code promo</span>
                                    <input id="promo-code" name="promo_code" type="text" value="{{ old('promo_code') }}" placeholder="PROMO-XXXXXXXX" autocomplete="off" maxlength="40" required>
                                </label>
                                <button class="pm-btn pm-btn-outline pm-btn-block" type="submit">Utiliser le code promo</button>
                            </form>
                        </section>
                    @endauth

                    <section class="pm-methods" aria-labelledby="pm-methods-title">
                        <h2 id="pm-methods-title">Comment payer</h2>
                        <div class="pm-list">
                            <article class="pm-method" aria-labelledby="card-method-title">
                                <h3 id="card-method-title">Paiement sécurisé</h3>
                                @if ($dodoEnabled)
                                    <p>Vous payez sur la page sécurisée de Dodo Payments, dans votre devise locale. Tous les moyens disponibles dans votre pays s’affichent :</p>
                                    <ul class="pm-payment-grid" aria-label="Moyens de paiement acceptés">
                                        @foreach ($paymentMethods as $method)
                                            <li class="pm-payment-chip">{{ $method }}</li>
                                        @endforeach
                                    </ul>
                                    <p>Les taxes éventuelles s’affichent avant de payer.</p>
                                @else
                                    <p>Vous payez sur la page sécurisée de Stripe. Les taxes éventuelles s’affichent avant de payer.</p>
                                @endif
                            </article>

                            <article class="pm-method" @if ($mopayVisible) id="mopay-method" @endif aria-labelledby="mopay-method-title">
                                <h3 id="mopay-method-title">Selon votre région</h3>
                                <p>Les moyens de paiement proposés dépendent de votre pays et de votre appareil.</p>

                                @if (auth()->check() && $mopayVisible)
                                    @if ($mopayReady)
                                        <form method="POST" action="{{ route('mopay.start', $plan->slug) }}" class="pm-mopay-form">
                                            @csrf
                                            <input type="hidden" name="quote_rwf" value="{{ $mopayQuote }}">
                                            <label class="pm-field">
                                                <span>Votre numéro Mobile Money</span>
                                                <input id="mopay-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07X XXX XXXX" value="{{ old('phone') }}" maxlength="30" required>
                                            </label>
                                            <button class="pm-btn pm-btn-primary pm-btn-block" type="submit">Payer {{ \App\Models\Enrollment::formatMoney($mopayQuote, 'RWF') }}</button>
                                            <small>Après validation, une demande de confirmation s’affiche sur votre téléphone. Taux de change : <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener">ExchangeRate-API</a></small>
                                        </form>
                                    @elseif (! ($mopayAvailable ?? false))
                                        <p class="pm-method-note">Le paiement Mobile Money est temporairement indisponible.</p>
                                    @else
                                        <p class="pm-method-note">Le montant Mobile Money est en cours de vérification. Rechargez la page pour réessayer.</p>
                                    @endif
                                @endif
                            </article>
                        </div>
                    </section>

                    @auth
                        <div class="pm-validation">
                            <form method="POST" action="{{ route('checkout', $plan->slug) }}">
                                @csrf
                                <button class="pm-btn pm-btn-primary pm-btn-block" type="submit" @disabled(! $cardAvailable)>
                                    Continuer vers le paiement
                                </button>
                            </form>
                            @if (! $cardAvailable)
                                <p class="pm-method-note">Le paiement par carte est temporairement indisponible.</p>
                            @endif
                            <p class="pm-legal">
                                {{ $durationLine }}<br>
                                Annulation possible dans les trois jours, par e-mail. <a href="{{ route('page', 'politique-de-retour') }}">Voir la politique de retour.</a>
                            </p>
                        </div>
                    @endauth
                </section>

                <aside class="pm-summary" aria-labelledby="pm-summary-title">
                    <div class="pm-plan">
                        <div class="pm-plan-text">
                            <h2 id="pm-summary-title">Forfait {{ $plan->name }}</h2>
                            <p class="pm-plan-sub">
                                {{ $planSummary }}
                                @guest
                                    <span class="pm-mobile-only">Prix en dollars canadiens</span>
                                @endguest
                                @auth
                                    <span class="pm-mobile-only">Prix en dollars canadiens</span>
                                @endauth
                            </p>
                        </div>
                        <span class="pm-price-mobile">{{ $plan->formatted_price }}</span>
                        <a class="pm-change pm-desktop-only" href="{{ $changePlanUrl }}">Changer</a>
                    </div>

                    <details class="pm-mobile-details">
                        <summary>
                            <span>Voir le contenu du forfait</span>
                            <img src="{{ $chevronIcon }}" alt="" width="20" height="20">
                        </summary>
                        <div class="pm-included">
                            @foreach ($features as $feature)
                                <div class="pm-line">
                                    <img src="{{ $checkIcon }}" alt="" width="20" height="20">
                                    <p>{{ $feature }}</p>
                                </div>
                            @endforeach
                        </div>
                        <div class="pm-total">
                            <div>
                                <p class="pm-total-label">Total</p>
                                <p class="pm-total-currency">Dollars canadiens (CAD)</p>
                            </div>
                            <p class="pm-total-price">{{ $plan->formatted_price }}</p>
                        </div>
                    </details>

                    <div class="pm-summary-body">
                        <div class="pm-included">
                            @foreach ($features as $feature)
                                <div class="pm-line">
                                    <img src="{{ $checkIcon }}" alt="" width="20" height="20">
                                    <p>{{ $feature }}</p>
                                </div>
                            @endforeach
                        </div>

                        <div class="pm-total">
                            <div>
                                <p class="pm-total-label">Total</p>
                                <p class="pm-total-currency">Dollars canadiens (CAD)</p>
                            </div>
                            <p class="pm-total-price">{{ $plan->formatted_price }}</p>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
@endsection
