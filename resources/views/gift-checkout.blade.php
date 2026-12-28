@extends('layouts.site')

@php
    $emailParts = explode('@', (string) $beneficiary->email, 2);
    $maskedEmail = (substr($emailParts[0] ?? '', 0, 2) ?: 'cl').'***@'.($emailParts[1] ?? '');
    $planSummary = $plan->isFormation() && $plan->lessons_count
        ? $plan->lessons_count.' cours particuliers · '.$plan->accessDurationLabel()
        : ($plan->group_key === 'simulateur' ? 'Simulateur d’expression' : 'Entraînement complet').' · '.$plan->accessDurationLabel();
    $features = $plan->features ?? [];
    $checkIcon = asset('media/design/checkout-check.svg');
    $chevronIcon = asset('media/design/checkout-chevron.svg');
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
                    <p class="pm-kicker">Paiement pour un proche</p>
                    <h1 id="pm-title">Payer le forfait de {{ $beneficiary->name }}</h1>
                    <p class="pm-hero-copy">Choisissez un moyen de paiement pour activer le forfait <strong>{{ $plan->name }}</strong> sur le compte de {{ $beneficiary->name }}. Aucun compte n’est nécessaire pour payer.</p>
                </div>
                <ul class="pm-trust" aria-label="Garanties de paiement">
                    <li>Chiffrement SSL</li>
                    <li>PCI DSS</li>
                    <li>Annulation sous 3 jours</li>
                </ul>
            </div>

            <div class="pm-grid">
                <section class="pm-main" aria-labelledby="pm-methods-title">
                    @if (session('status'))
                        <div class="pm-notice" role="status">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="pm-alert" role="alert">{{ $errors->first() }}</div>
                    @endif

                    @if (! $available)
                        <div class="pm-card">
                            <h2 class="pm-gift-title">Ce lien de paiement n’est plus utilisable</h2>
                            <p class="pm-gift-copy">{{ $reason }}</p>
                            <div class="pm-guest-actions">
                                <a class="pm-btn pm-btn-primary" href="{{ route('home', ['vue' => 'tarifs']) }}">Voir les forfaits</a>
                                <a class="pm-btn pm-btn-outline" href="{{ route('page', 'contactez-nous') }}">Nous contacter</a>
                            </div>
                        </div>
                    @else
                        <div class="pm-card pm-gift-beneficiary">
                            <div class="pm-account-avatar" aria-hidden="true">{{ strtoupper(substr($beneficiary->name ?: $beneficiary->email, 0, 1)) }}</div>
                            <div class="pm-account-text">
                                <span>Paiement effectué pour</span>
                                <strong>{{ $beneficiary->name }}</strong>
                                <small>{{ $maskedEmail }} · Le forfait sera activé sur ce compte après confirmation.</small>
                            </div>
                        </div>

                        <section class="pm-card pm-payment-section" aria-labelledby="pm-methods-title">
                            <div class="pm-section-head">
                                <h2 id="pm-methods-title">Choisissez votre moyen de paiement</h2>
                                <p>Cliquez sur un moyen pour démarrer le paiement sécurisé. Les moyens disponibles dans votre pays sont affichés en premier.</p>
                            </div>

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

                            @if (count($paymentRegions['primary']))
                                <div class="pm-method-group">
                                    <div class="pm-group-head">
                                        <h3>Les plus utilisés — {{ $paymentRegions['label'] }}</h3>
                                        <span class="pm-group-pill">Priorité locale</span>
                                    </div>
                                    <div class="pm-method-grid">
                                        @foreach ($paymentRegions['primary'] as $method)
                                            <form method="POST" action="{{ route('payment.link.checkout', ['token' => $link->token]) }}" class="pm-method-form">
                                                @csrf
                                                <input type="hidden" name="payment_method" value="{{ $method['key'] }}">
                                                <button type="submit" class="pm-method-card is-regional" aria-label="Payer avec {{ $method['label'] }}">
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
                                                <form method="POST" action="{{ route('payment.link.checkout', ['token' => $link->token]) }}" class="pm-method-form">
                                                    @csrf
                                                    <input type="hidden" name="payment_method" value="{{ $method['key'] }}">
                                                    <button type="submit" class="pm-method-card" aria-label="Payer avec {{ $method['label'] }}">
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
                        </section>
                    @endif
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
                            <li>Forfait activé pour {{ $beneficiary->name }} après confirmation</li>
                            <li>Assistance par WhatsApp et e-mail</li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </div>
@endsection
