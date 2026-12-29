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
    $methodQuotes = $methodQuotes ?? [];
    $planCurrency = strtoupper((string) $plan->currency);
    $planCurrencyName = match ($planCurrency) {
        'USD' => 'Dollars américains (USD)',
        'CAD' => 'Dollars canadiens (CAD)',
        default => $planCurrency,
    };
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
                    <h1 id="pm-title">Payer le forfait de {{ $beneficiary->name }}</h1>
                </div>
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
                                <span>Paiement pour</span>
                                <strong>{{ $beneficiary->name }}</strong>
                            </div>
                        </div>

                        <section class="pm-card pm-payment-section" aria-labelledby="pm-methods-title">
                            <div class="pm-section-head">
                                <h2 id="pm-methods-title">Choisissez votre moyen de paiement</h2>
                            </div>

                            <div class="pm-region-banner">
                                <span class="pm-region-pin" aria-hidden="true"></span>
                                <div class="pm-region-banner-text">
                                    <span>Votre région détectée</span>
                                    <strong>{{ $paymentRegions['label'] }}</strong>
                                </div>
                                <span class="pm-region-count">{{ $paymentRegions['total'] }} moyens</span>
                            </div>

                            <p class="pm-method-note">Le forfait est à {{ $plan->formatted_price }} {{ $planCurrency }}@if (! empty($localQuote['label'])) <span class="pm-local-eq">≈ {{ $localQuote['label'] }}</span>@endif. Le paiement est débité en dollars canadiens.</p>

                            <div class="pm-brand-strip" aria-label="Cartes acceptées">
                                @foreach ($cardBrands as $brand => $brandLabel)
                                    <img src="{{ asset('media/payments/brands/'.$brand.'.svg') }}" alt="{{ $brandLabel }}" width="46" height="30" loading="lazy">
                                @endforeach
                            </div>

                            @if (count($paymentRegions['primary']))
                                <div class="pm-method-group">
                                    <div class="pm-group-head">
                                        <h3>Les plus utilisés — {{ $paymentRegions['label'] }}</h3>
                                    </div>
                                    <div class="pm-method-grid">
                                        @foreach ($paymentRegions['primary'] as $method)
                                            @include('partials.checkout-method-card', [
                                                'method' => $method,
                                                'action' => route('payment.link.checkout', ['token' => $link->token]),
                                                'regional' => true,
                                            ])
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if (count($paymentRegions['others']))
                                <details class="pm-more">
                                    <summary class="pm-more-btn">
                                        <span class="pm-more-closed">Voir plus de moyens de paiement</span>
                                        <span class="pm-more-open">Masquer les autres moyens</span>
                                        <span class="pm-more-count">{{ count($paymentRegions['others']) }}</span>
                                    </summary>
                                    <div class="pm-more-body">
                                        <div class="pm-method-grid">
                                            @foreach ($paymentRegions['others'] as $method)
                                                @include('partials.checkout-method-card', [
                                                    'method' => $method,
                                                    'action' => route('payment.link.checkout', ['token' => $link->token]),
                                                    'showHint' => true,
                                                ])
                                            @endforeach
                                        </div>
                                    </div>
                                </details>
                            @endif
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
                                <span class="pm-mobile-only">Prix en {{ $planCurrencyName }}</span>
                            </p>
                        </div>
                        <span class="pm-price-mobile">{{ $plan->formatted_price }} {{ $planCurrency }}@include('partials.local-equivalent')</span>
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
                                <p class="pm-total-currency">{{ $planCurrencyName }}</p>
                            </div>
                            <p class="pm-total-price">{{ $plan->formatted_price }}</p>
                            @include('partials.local-equivalent')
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
                                <p class="pm-total-currency">{{ $planCurrencyName }}</p>
                            </div>
                            <p class="pm-total-price">{{ $plan->formatted_price }}</p>
                            @include('partials.local-equivalent')
                        </div>

                    </div>
                </aside>
            </div>
        </div>
    </div>
@endsection
