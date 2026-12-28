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
    $paymentRegions = $paymentRegions ?? [
        'code' => '',
        'country' => null,
        'group' => 'international',
        'label' => 'International',
        'primary' => [],
        'others' => [],
        'total' => 0,
    ];
    $cardBrands = [
        'visa' => 'Visa',
        'master' => 'Mastercard',
        'american_express' => 'American Express',
        'discover' => 'Discover',
        'jcb' => 'JCB',
        'unionpay' => 'UnionPay',
    ];
@endphp

@section('body-class', 'figma-checkout')
@section('compact-label', 'Retour aux forfaits')
@section('compact-label-mobile', 'Les forfaits')
@section('compact-link', route('home', ['vue' => 'tarifs']))

@section('content')
    <div class="pm-page">
        <div class="pm-container">
            <div class="pm-hero">
                <div>
                    <p class="pm-kicker">Paiement sécurisé</p>
                    <h1 id="pm-title">{{ auth()->check() ? 'Finalisez votre paiement' : 'Connectez-vous pour payer' }}</h1>
                    <p class="pm-hero-copy">Choisissez un moyen de paiement. Vous serez redirigé vers la page sécurisée pour confirmer votre commande.</p>
                </div>
                <ul class="pm-trust" aria-label="Garanties de paiement">
                    <li>Chiffrement SSL</li>
                    <li>PCI DSS</li>
                    <li>Annulation sous 3 jours</li>
                </ul>
            </div>

            <div class="pm-grid">
                <section class="pm-main" aria-labelledby="pm-title">
                    @auth
                        <div class="pm-account">
                            <div class="pm-account-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}</div>
                            <div class="pm-account-text">
                                <span>Compte connecté</span>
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
                        @if (! empty($paymentLink))
                            @php($shareUrl = route('payment.link.show', ['token' => $paymentLink->token]))
                            <section class="pm-card pm-share" aria-labelledby="pm-share-title">
                                <div class="pm-share-head">
                                    <span class="pm-share-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none"><path d="M10 13a5 5 0 0 0 7.07 0l2.12-2.12a5 5 0 0 0-7.07-7.07L10.93 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M14 11a5 5 0 0 0-7.07 0L4.81 13.12a5 5 0 0 0 7.07 7.07L13.07 19" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                    </span>
                                    <div>
                                        <h2 id="pm-share-title">Faire payer ce forfait par quelqu’un d’autre</h2>
                                        <p>Copiez ce lien sécurisé et envoyez-le à un proche. Il pourra payer le forfait <strong>{{ $plan->name }}</strong> sans se connecter à votre compte. Lien valable jusqu’au {{ $paymentLink->expires_at?->translatedFormat('j F Y') }}.</p>
                                    </div>
                                </div>
                                <div class="pm-share-row" data-copy-wrap>
                                    <input type="text" value="{{ $shareUrl }}" readonly aria-label="Lien de paiement à partager" onfocus="this.select()">
                                    <button class="pm-btn pm-btn-outline" type="button" data-copy="{{ $shareUrl }}" data-copied-label="Lien copié !" data-copy-status="payment-link-copy-status">
                                        <span class="icon icon-copy" aria-hidden="true"></span><span data-copy-label>Copier le lien</span>
                                    </button>
                                </div>
                                <p class="referral-copy-status" id="payment-link-copy-status" role="status" aria-live="polite" hidden>
                                    <span class="icon icon-circle-check" aria-hidden="true"></span>Lien copié dans le presse-papiers !
                                </p>
                            </section>
                        @endif

                        <section class="pm-card pm-promo" aria-labelledby="pm-promo-title">
                            <h2 id="pm-promo-title">Vous avez un code promo ?</h2>
                            <p>Activez ce forfait gratuitement avec un code à usage unique fourni par notre équipe.</p>
                            <form method="POST" action="{{ route('checkout.promo', $plan->slug) }}" class="pm-promo-form">
                                @csrf
                                <label class="pm-field">
                                    <span>Code promo</span>
                                    <input id="promo-code" name="promo_code" type="text" value="{{ old('promo_code') }}" placeholder="PROMO-XXXXXXXX" autocomplete="off" maxlength="40" required>
                                </label>
                                <button class="pm-btn pm-btn-outline" type="submit">Utiliser le code promo</button>
                            </form>
                        </section>
                    @endauth

                    <section class="pm-card pm-payment-section" aria-labelledby="pm-methods-title">
                        <div class="pm-section-head">
                            <h2 id="pm-methods-title">Choisissez votre moyen de paiement</h2>
                            <p>Cliquez sur un moyen pour démarrer le paiement sécurisé. Les moyens disponibles dans votre pays sont affichés en premier.</p>
                        </div>

                        @if ($dodoEnabled)
                            <div class="pm-region-banner">
                                <span class="pm-region-pin" aria-hidden="true"></span>
                                <div class="pm-region-banner-text">
                                    <span>Votre région détectée</span>
                                    <strong>{{ $paymentRegions['label'] }}</strong>
                                </div>
                                <span class="pm-region-count">{{ $paymentRegions['total'] }} moyens</span>
                            </div>

                            <div class="pm-brand-strip" aria-label="Cartes acceptées">
                                @foreach ($cardBrands as $brand => $brandLabel)
                                    <img src="{{ asset('media/payments/brands/'.$brand.'.svg') }}" alt="{{ $brandLabel }}" width="46" height="30" loading="lazy">
                                @endforeach
                            </div>

                            @if ($mopayVisible)
                                <article class="pm-mopay-panel" id="mopay-method" aria-labelledby="mopay-method-title">
                                    <div class="pm-mopay-panel-head">
                                        <span class="pm-method-logo">
                                            <img src="{{ asset('media/payments/momo.svg') }}" alt="Logo Mobile Money" class="pm-method-logo-img" loading="lazy">
                                        </span>
                                        <div>
                                            <h3 id="mopay-method-title">Mobile Money au Rwanda</h3>
                                            <p>Payez directement en RWF depuis votre téléphone, sans carte bancaire.</p>
                                        </div>
                                    </div>

                                    @if (auth()->check())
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
                                    @else
                                        <p class="pm-method-note">Connectez-vous pour payer par Mobile Money au Rwanda.</p>
                                    @endif
                                </article>
                            @endif

                            @if (count($paymentRegions['primary']))
                                <div class="pm-method-group">
                                    <div class="pm-group-head">
                                        <h3>Les plus utilisés — {{ $paymentRegions['label'] }}</h3>
                                        <span class="pm-group-pill">Priorité locale</span>
                                    </div>
                                    <div class="pm-method-grid">
                                        @foreach ($paymentRegions['primary'] as $method)
                                            <form method="POST" action="{{ route('checkout', $plan->slug) }}" class="pm-method-form">
                                                @csrf
                                                <input type="hidden" name="payment_method" value="{{ $method['key'] }}">
                                                <button type="submit" class="pm-method-card is-regional" aria-label="Payer avec {{ $method['label'] }}" @disabled(! $cardAvailable)>
                                                    <span class="pm-method-logo {{ in_array($method['key'], ['credit', 'debit'], true) ? 'is-cards' : '' }}">
                                                        @if ($method['key'] === 'credit')
                                                            <span class="pm-card-logos">
                                                                <img src="{{ asset('media/payments/brands/visa.svg') }}" alt="" width="38" height="24">
                                                                <img src="{{ asset('media/payments/brands/master.svg') }}" alt="" width="38" height="24">
                                                            </span>
                                                        @elseif ($method['key'] === 'debit')
                                                            <span class="pm-card-logos">
                                                                <img src="{{ asset('media/payments/brands/visa.svg') }}" alt="" width="38" height="24">
                                                                <img src="{{ asset('media/payments/brands/maestro.svg') }}" alt="" width="38" height="24">
                                                            </span>
                                                        @else
                                                            <img src="{{ asset('media/payments/'.$method['key'].'.svg') }}" alt="" class="pm-method-logo-img" loading="lazy">
                                                        @endif
                                                    </span>
                                                    <span class="pm-method-copy">
                                                        <strong>{{ $method['label'] }}</strong>
                                                        <small>{{ $method['hint'] }}</small>
                                                    </span>
                                                    <span class="pm-method-go" aria-hidden="true">
                                                        <svg viewBox="0 0 20 20" width="18" height="18" fill="none"><path d="M7.5 4.5 13 10l-5.5 5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                    </span>
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if (count($paymentRegions['others']))
                                <details class="pm-more">
                                    <summary class="pm-more-btn">
                                        <span>Voir plus de moyens de paiement</span>
                                        <span class="pm-more-count">+{{ count($paymentRegions['others']) }}</span>
                                    </summary>
                                    <div class="pm-more-body">
                                        <div class="pm-group-head">
                                            <h3>Tous les autres moyens disponibles</h3>
                                            <span class="pm-group-pill is-muted">{{ count($paymentRegions['others']) }} moyens</span>
                                        </div>
                                        <div class="pm-method-grid">
                                            @foreach ($paymentRegions['others'] as $method)
                                                <form method="POST" action="{{ route('checkout', $plan->slug) }}" class="pm-method-form">
                                                    @csrf
                                                    <input type="hidden" name="payment_method" value="{{ $method['key'] }}">
                                                    <button type="submit" class="pm-method-card" aria-label="Payer avec {{ $method['label'] }}" @disabled(! $cardAvailable)>
                                                        <span class="pm-method-logo">
                                                            <img src="{{ asset('media/payments/'.$method['key'].'.svg') }}" alt="" class="pm-method-logo-img" loading="lazy">
                                                        </span>
                                                        <span class="pm-method-copy">
                                                            <strong>{{ $method['label'] }}</strong>
                                                            <small>{{ $method['hint'] }}</small>
                                                        </span>
                                                        <span class="pm-method-go" aria-hidden="true">
                                                            <svg viewBox="0 0 20 20" width="18" height="18" fill="none"><path d="M7.5 4.5 13 10l-5.5 5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                        </span>
                                                    </button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </div>
                                </details>
                            @endif

                            <p class="pm-method-note pm-payment-footnote">La disponibilité exacte dépend de votre pays, de votre appareil et de votre banque. Les taxes éventuelles s’affichent avant de payer sur la page Dodo Payments.</p>
                        @else
                            <article class="pm-method" aria-labelledby="card-method-title">
                                <h3 id="card-method-title">Paiement sécurisé</h3>
                                <p>Vous payez sur la page sécurisée de Stripe. Les taxes éventuelles s’affichent avant de payer.</p>
                            </article>
                        @endif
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
                            <p class="pm-summary-kicker">Votre commande</p>
                            <h2 id="pm-summary-title">Forfait {{ $plan->name }}</h2>
                            <p class="pm-plan-sub">
                                {{ $planSummary }}
                                <span class="pm-mobile-only">Prix en dollars canadiens</span>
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

                        <ul class="pm-summary-trust">
                            <li>Paiement traité de façon sécurisée</li>
                            <li>Accès ouvert après confirmation</li>
                            <li>Assistance par WhatsApp et e-mail</li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </div>
@endsection
