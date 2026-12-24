@extends(($memberLayout ?? false) ? 'layouts.member' : 'layouts.site')

@php
    // Official provider logos: drop the files you received from Stripe / MTN MoMo here and they appear automatically.
    $brandLogo = function (array $names): ?string {
        foreach ($names as $name) {
            if (is_file(public_path('media/payments/'.$name))) {
                return asset('media/payments/'.$name);
            }
        }

        return null;
    };
    $stripeLogo = $brandLogo(['stripe.svg', 'stripe.png']);
    $dodoLogo = $brandLogo(['dodo.svg', 'dodo.png']);
    $momoLogo = $brandLogo(['momo.svg', 'momo.png', 'mtn-momo.svg', 'mtn-momo.png']);
    $mopayReady = $mopayAvailable && (! auth()->check() || $mopayQuote !== null);
    [$priceMain, $priceCents] = array_pad(explode(',', preg_replace('/[^\d,]/', '', $plan->formatted_price)), 2, '00');
@endphp

@section('body-class', 'figma-checkout')
@section('compact-label', 'Retour aux forfaits')
@section('compact-link', route('home', ['vue' => 'tarifs']))

@section('content')
    <div class="chk-page">
        <div class="chk-shell">
            <nav class="chk-steps" aria-label="Étapes du paiement">
                <span class="chk-step is-done"><span class="icon icon-check" aria-hidden="true"></span>Forfait</span>
                <span class="chk-step-line" aria-hidden="true"></span>
                <span class="chk-step is-current" aria-current="step"><span class="chk-step-num">2</span>Paiement</span>
                <span class="chk-step-line" aria-hidden="true"></span>
                <span class="chk-step"><span class="chk-step-num">3</span>Accès</span>
            </nav>

            <div class="chk-grid">
                <section class="chk-main" aria-labelledby="chk-title">
                    <header class="chk-head">
                        <span class="chk-eyebrow"><span class="icon icon-shield-check" aria-hidden="true"></span>Paiement sécurisé</span>
                        <h1 id="chk-title">{{ auth()->check() ? 'Finalisez votre paiement' : 'Connectez-vous pour payer' }}</h1>
                        <p>
                            @if ($currentEnrollment)
                                Le nouveau forfait est payé au prix affiché et démarre à la confirmation. L’accès déjà payé reste valide jusqu’à son échéance.
                            @else
                                Le paiement confirmé ouvre l’accès à toutes les séries publiées pendant la durée du forfait.
                            @endif
                        </p>
                    </header>

                    @auth
                        <div class="chk-account">
                            <span class="chk-account-icon"><span class="icon icon-user-round" aria-hidden="true"></span></span>
                            <div>
                                <small>Votre compte</small>
                                <strong>{{ auth()->user()->email }}</strong>
                            </div>
                            <a class="chk-account-link" href="{{ route('member.billing') }}">Mes paiements <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                        </div>
                    @endauth

                    @guest
                        <div class="chk-guest">
                            <div>
                                <strong>Un compte est nécessaire</strong>
                                <p>Créez un compte ou connectez-vous pour payer et retrouver vos tests.</p>
                            </div>
                            <div class="chk-guest-actions">
                                <a class="chk-btn chk-btn-primary" href="{{ route('login') }}"><span class="icon icon-log-in" aria-hidden="true"></span>Se connecter</a>
                                <a class="chk-btn chk-btn-ghost" href="{{ route('registration') }}"><span class="icon icon-user-round-plus" aria-hidden="true"></span>Créer un compte</a>
                            </div>
                        </div>
                    @endguest

                    @if ($errors->any())
                        <div class="chk-alert" role="alert">
                            <span class="icon icon-circle-alert" aria-hidden="true"></span>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <div class="chk-methods-head">
                        <h2>Choisissez votre mode de paiement</h2>
                        <span>Montant total : <strong>{{ $plan->formatted_price }}</strong></span>
                    </div>

                    <div class="chk-methods">
                        {{-- Card payment (Stripe) --}}
                        @if (! ($dodoEnabled ?? false))
                            <article class="chk-method chk-method-card" aria-labelledby="stripe-method">
                                <div class="chk-method-top">
                                    <span class="chk-logo {{ $stripeLogo ? 'has-image' : '' }}">
                                        @if ($stripeLogo)
                                            <img src="{{ $stripeLogo }}" alt="Stripe" loading="lazy">
                                        @else
                                            <span class="icon icon-credit-card" aria-hidden="true"></span>
                                        @endif
                                    </span>
                                    <div class="chk-method-text">
                                        <span class="chk-method-badge">Recommandé</span>
                                        <h3 id="stripe-method">Carte bancaire</h3>
                                        <p>Paiement sécurisé par Stripe</p>
                                    </div>
                                    <span class="chk-method-amount">{{ $plan->formatted_price }}</span>
                                </div>
                                <ul class="chk-chips" aria-label="Cartes acceptées">
                                    <li>Visa</li><li>Mastercard</li><li>American Express</li>
                                </ul>
                                @auth
                                    <form method="POST" action="{{ route('checkout', $plan->slug) }}" class="chk-form">
                                        @csrf
                                        <button class="chk-btn chk-btn-primary" type="submit" @disabled(! ($stripeAvailable ?? false))>
                                            <span class="icon icon-lock-keyhole" aria-hidden="true"></span>Payer {{ $plan->formatted_price }} par carte
                                        </button>
                                        @if (! ($stripeAvailable ?? false))
                                            <p class="chk-fine chk-fine-left">Le paiement par carte est temporairement indisponible.</p>
                                        @endif
                                    </form>
                                @endauth
                            </article>
                        @endif

                        {{-- Card payment (Dodo Payments) — kept hidden until Dodo is activated --}}
                        @if ($dodoEnabled ?? false)
                        <article class="chk-method chk-method-card" aria-labelledby="dodo-method">
                            <div class="chk-method-top">
                                <span class="chk-logo {{ $dodoLogo ? 'has-image' : '' }}">
                                    @if ($dodoLogo)
                                        <img src="{{ $dodoLogo }}" alt="Dodo Payments" loading="lazy">
                                    @else
                                        <span class="icon icon-credit-card" aria-hidden="true"></span>
                                    @endif
                                </span>
                                <div class="chk-method-text">
                                    <h3 id="dodo-method">Carte bancaire</h3>
                                    <p>Paiement sécurisé par Dodo Payments</p>
                                </div>
                                <span class="chk-method-amount">{{ $plan->formatted_price }}</span>
                            </div>
                            <ul class="chk-chips" aria-label="Cartes acceptées">
                                <li>Visa</li><li>Mastercard</li><li>American Express</li>
                            </ul>
                            @auth
                                <form method="POST" action="{{ route('checkout', $plan->slug) }}" class="chk-form">
                                    @csrf
                                    <button class="chk-btn chk-btn-primary" type="submit" @disabled(! ($dodoAvailable ?? false))>
                                        <span class="icon icon-lock-keyhole" aria-hidden="true"></span>Payer {{ $plan->formatted_price }} par carte
                                    </button>
                                    @if (! ($dodoAvailable ?? false))
                                        <p class="chk-fine chk-fine-left">Le paiement par carte est temporairement indisponible.</p>
                                    @endif
                                </form>
                            @endauth
                        </article>
                        @endif

                        {{-- Mobile Money (MoPay) — Rwanda only --}}
                        @if ($mopayVisible ?? false)
                            <article class="chk-method chk-method-momo" aria-labelledby="mopay-method">
                                <div class="chk-method-top">
                                    <span class="chk-logo {{ $momoLogo ? 'has-image' : '' }}">
                                        @if ($momoLogo)
                                            <img src="{{ $momoLogo }}" alt="MTN Mobile Money" loading="lazy">
                                        @else
                                            <span class="icon icon-smartphone-nfc" aria-hidden="true"></span>
                                        @endif
                                    </span>
                                    <div class="chk-method-text">
                                        <h3 id="mopay-method">Mobile Money</h3>
                                        <p>Rwanda · paiement en RWF via MoPay</p>
                                    </div>
                                    @if ($mopayQuote)
                                        <span class="chk-method-amount">{{ \App\Models\Enrollment::formatMoney($mopayQuote, 'RWF') }}</span>
                                    @endif
                                </div>
                                <ul class="chk-chips" aria-label="Moyens acceptés">
                                    <li>MTN MoMo</li><li>Confirmation sur votre téléphone</li>
                                </ul>
                                @if (auth()->check() && $mopayReady)
                                    <form method="POST" action="{{ route('mopay.start', $plan->slug) }}" class="chk-form">
                                        @csrf
                                        <input type="hidden" name="quote_rwf" value="{{ $mopayQuote }}">
                                        <label class="chk-field">
                                            <span>Votre numéro Mobile Money</span>
                                            <span class="chk-input">
                                                <span class="chk-input-prefix" aria-hidden="true"><span class="icon icon-phone"></span></span>
                                                <input id="mopay-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07X XXX XXXX" value="{{ old('phone') }}" maxlength="30" required>
                                            </span>
                                        </label>
                                        <button class="chk-btn chk-btn-momo" type="submit">
                                            <span class="icon icon-smartphone" aria-hidden="true"></span>Payer {{ \App\Models\Enrollment::formatMoney($mopayQuote, 'RWF') }}
                                        </button>
                                        <small class="chk-fine">Après validation, une demande de confirmation s’affiche directement sur votre téléphone. Taux de change : <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener">ExchangeRate-API</a></small>
                                    </form>
                                @elseif (auth()->check() && ! $mopayAvailable)
                                    <div class="chk-form">
                                        <p class="chk-fine chk-fine-left">Le paiement Mobile Money est temporairement indisponible.</p>
                                    </div>
                                @elseif (auth()->check())
                                    <div class="chk-form">
                                        <p class="chk-fine chk-fine-left">Le montant Mobile Money est en cours de vérification. Rechargez la page pour réessayer.</p>
                                    </div>
                                @endif
                            </article>
                        @endif
                    </div>

                    <ul class="chk-trust">
                        <li><span class="icon icon-shield-check" aria-hidden="true"></span>Paiement chiffré et sécurisé</li>
                        <li><span class="icon icon-badge-check" aria-hidden="true"></span>Accès activé après confirmation</li>
                        <li><span class="icon icon-headset" aria-hidden="true"></span>Assistance par e-mail</li>
                    </ul>

                    <p class="chk-policy">
                        <span class="icon icon-info" aria-hidden="true"></span>
                        <span>Paiement unique en CAD, sans renouvellement automatique. Consultez nos <a href="{{ route('page', 'mentions-legales-et-cgu') }}">conditions d’utilisation</a>, notre <a href="{{ route('page', 'politique-de-confidentialite') }}">politique de confidentialité</a> et notre <a href="{{ route('page', 'politique-de-retour') }}">politique de remboursement et d’annulation</a>.</span>
                    </p>
                </section>

                <aside class="chk-aside" aria-labelledby="chk-summary-title">
                    <div class="chk-summary">
                        <div class="chk-summary-head">
                            <span class="chk-plan-tag"><span class="icon icon-layers" aria-hidden="true"></span>Votre forfait</span>
                            <h2 id="chk-summary-title">Forfait {{ $plan->name }}</h2>
                            @if ($currentEnrollment)
                                <p class="chk-summary-help">Forfait actuel · {{ $currentEnrollment->plan->name }}</p>
                            @endif
                        </div>

                        <div class="chk-price" aria-label="{{ $plan->formatted_price }}">
                            <span class="chk-price-cur" aria-hidden="true">$</span><strong aria-hidden="true">{{ $priceMain }}</strong><span class="chk-price-cents" aria-hidden="true">,{{ $priceCents }}</span>
                            <small>{{ strtoupper($plan->currency ?? 'CAD') }} · forfait {{ $plan->accessDurationLabel() }}</small>
                        </div>

                        <p class="chk-billing"><span class="icon icon-check" aria-hidden="true"></span>Paiement unique · aucun renouvellement automatique</p>

                        <dl class="chk-facts">
                            <div><dt><span class="icon icon-calendar-days" aria-hidden="true"></span>Accès</dt><dd>{{ $plan->accessDurationLabel() }}</dd></div>
                            @if ($plan->usage_limit)
                                <div><dt><span class="icon icon-ticket-check" aria-hidden="true"></span>Utilisations</dt><dd>{{ $plan->usage_limit }}</dd></div>
                            @endif
                            <div><dt><span class="icon icon-zap" aria-hidden="true"></span>Activation</dt><dd>Après confirmation du paiement</dd></div>
                        </dl>

                        @if (! empty($plan->features))
                            <div class="chk-features">
                                <h3>Ce forfait comprend</h3>
                                <ul role="list">
                                    @foreach ($plan->features as $feature)
                                        <li><span class="icon icon-check" aria-hidden="true"></span>{{ $feature }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>

                    <div class="chk-assurance">
                        <span class="chk-assurance-icon"><span class="icon icon-shield-check" aria-hidden="true"></span></span>
                        <div>
                            <strong>Transaction protégée</strong>
                            <p>Vous serez redirigé vers une page de paiement sécurisée. L’accès s’ouvre automatiquement après confirmation.</p>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
@endsection
