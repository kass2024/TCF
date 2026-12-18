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
    $momoLogo = $brandLogo(['momo.svg', 'momo.png', 'mtn-momo.svg', 'mtn-momo.png']);
    $mopayReady = $mopayAvailable && (! auth()->check() || $mopayQuote !== null);
    [$priceMain, $priceCents] = array_pad(explode(',', preg_replace('/[^\d,]/', '', $plan->formatted_price)), 2, '00');
@endphp

@section('content')
    @unless ($memberLayout ?? false)
        @include('partials.banner')
    @endunless

    <div class="co-section">
        <div class="container co-layout">
            {{-- ============ Plan summary ============ --}}
            <aside class="co-summary" aria-labelledby="co-summary-title">
                <div class="co-plan">
                    <span class="co-plan-tag"><span class="icon icon-layers" aria-hidden="true"></span>Votre forfait</span>
                    <h2 id="co-summary-title">{{ $plan->name }}</h2>
                    @if ($currentEnrollment)
                        <p class="field-help">Forfait actuel · {{ $currentEnrollment->plan->name }}</p>
                    @endif
                    <p class="co-price" aria-label="{{ $plan->formatted_price }}">
                        <span class="co-price-cur" aria-hidden="true">$</span><strong aria-hidden="true">{{ $priceMain }}</strong><span class="co-price-cents" aria-hidden="true">,{{ $priceCents }}</span>
                        <small>{{ strtoupper($plan->currency ?? 'CAD') }} · forfait {{ $plan->accessDurationLabel() }}</small>
                    </p>
                    <dl class="co-facts">
                        <div><dt><span class="icon icon-calendar-days" aria-hidden="true"></span>Accès</dt><dd>{{ $plan->accessDurationLabel() }}</dd></div>
                        @if ($plan->usage_limit)
                            <div><dt><span class="icon icon-ticket-check" aria-hidden="true"></span>Utilisations</dt><dd>{{ $plan->usage_limit }}</dd></div>
                        @endif
                        <div><dt><span class="icon icon-zap" aria-hidden="true"></span>Activation</dt><dd>Après confirmation du paiement</dd></div>
                    </dl>
                </div>

                @if (! empty($plan->features))
                    <div class="co-features">
                        <h3>Ce forfait comprend</h3>
                        <ul role="list">
                            @foreach ($plan->features as $feature)
                                <li><span class="icon icon-check" aria-hidden="true"></span>{{ $feature }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>

            {{-- ============ Payment ============ --}}
            <section class="co-pay" aria-labelledby="co-pay-title">
                <header class="co-pay-head">
                    <span class="co-step"><span class="icon icon-wallet" aria-hidden="true"></span></span>
                    <div>
                        <h2 id="co-pay-title">Choisissez votre mode de paiement</h2>
                        @if ($currentEnrollment)
                            <p>Le nouveau forfait est payé au prix affiché et démarre à la confirmation. L’accès déjà payé reste valide jusqu’à son échéance.</p>
                        @else
                            <p>Le paiement confirmé ouvre l’accès à toutes les séries publiées pendant la durée du forfait.</p>
                        @endif
                    </div>
                </header>

                @if ($errors->any())
                    <div class="co-alert" role="alert"><span class="icon icon-circle-alert" aria-hidden="true"></span>{{ $errors->first() }}</div>
                @endif

                <div class="co-methods">
                    {{-- Card payment (Stripe) --}}
                    <article class="co-method is-stripe" aria-labelledby="stripe-method">
                        <div class="co-method-top">
                            <span class="co-logo {{ $stripeLogo ? 'has-image' : '' }}">
                                @if ($stripeLogo)
                                    <img src="{{ $stripeLogo }}" alt="Stripe" loading="lazy">
                                @else
                                    <span class="icon icon-credit-card" aria-hidden="true"></span>
                                @endif
                            </span>
                            <div class="co-method-text">
                                <h3 id="stripe-method">Carte bancaire</h3>
                                <p>Paiement sécurisé par Stripe</p>
                            </div>
                            <span class="co-method-amount">{{ $plan->formatted_price }}</span>
                        </div>
                        <ul class="co-chips" aria-label="Cartes acceptées">
                            <li>Visa</li><li>Mastercard</li><li>American Express</li>
                        </ul>
                        @auth
                            <form method="POST" action="{{ route('checkout', $plan->slug) }}" class="co-form">
                                @csrf
                                <button class="co-btn co-btn-stripe" type="submit">
                                    <span class="icon icon-lock-keyhole" aria-hidden="true"></span>Payer {{ $plan->formatted_price }} par carte
                                </button>
                            </form>
                        @endauth
                    </article>

                    {{-- Mobile Money (MoPay) --}}
                        <article class="co-method is-momo" aria-labelledby="mopay-method">
                            <div class="co-method-top">
                                <span class="co-logo {{ $momoLogo ? 'has-image' : '' }}">
                                    @if ($momoLogo)
                                        <img src="{{ $momoLogo }}" alt="MTN Mobile Money" loading="lazy">
                                    @else
                                        <span class="icon icon-smartphone-nfc" aria-hidden="true"></span>
                                    @endif
                                </span>
                                <div class="co-method-text">
                                    <h3 id="mopay-method">Mobile Money</h3>
                                    <p>Rwanda · paiement en RWF via MoPay</p>
                                </div>
                                @if ($mopayQuote)
                                    <span class="co-method-amount">{{ \App\Models\Enrollment::formatMoney($mopayQuote, 'RWF') }}</span>
                                @endif
                            </div>
                            <ul class="co-chips" aria-label="Moyens acceptés">
                                <li>MTN MoMo</li><li>Confirmation sur votre téléphone</li>
                            </ul>
                            @if (auth()->check() && $mopayReady)
                                <form method="POST" action="{{ route('mopay.start', $plan->slug) }}" class="co-form">
                                    @csrf
                                    <input type="hidden" name="quote_rwf" value="{{ $mopayQuote }}">
                                    <label class="co-field">
                                        <span>Votre numéro Mobile Money</span>
                                        <span class="co-input">
                                            <span class="co-input-prefix" aria-hidden="true"><span class="icon icon-phone"></span></span>
                                            <input id="mopay-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07X XXX XXXX" value="{{ old('phone') }}" maxlength="30" required>
                                        </span>
                                    </label>
                                    <button class="co-btn co-btn-momo" type="submit">
                                        <span class="icon icon-smartphone" aria-hidden="true"></span>Payer {{ \App\Models\Enrollment::formatMoney($mopayQuote, 'RWF') }}
                                    </button>
                                    <small class="co-fine">Taux de change : <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener">ExchangeRate-API</a></small>
                                </form>
                            @elseif (auth()->check())
                                <div class="co-form">
                                    <p class="co-fine co-fine-left">Payez par Mobile Money avec l’aide de notre équipe : nous vous envoyons le montant en RWF et confirmons votre accès.</p>
                                    <a class="co-btn co-btn-momo" href="https://wa.me/{{ preg_replace('/\D/', '', config('tcf.phone')) }}?text={{ rawurlencode('Bonjour, je souhaite payer le forfait '.$plan->name.' par Mobile Money MTN.') }}" target="_blank" rel="noopener">
                                        <span class="icon icon-message-circle" aria-hidden="true"></span>Payer par MoMo via WhatsApp
                                    </a>
                                </div>
                            @endif
                        </article>
                </div>

                @guest
                    <div class="co-account">
                        <span class="co-account-icon"><span class="icon icon-user-round" aria-hidden="true"></span></span>
                        <div>
                            <strong>Connectez-vous pour payer</strong>
                            <p>Créez un compte ou connectez-vous pour payer et retrouver vos tests.</p>
                        </div>
                        <div class="co-account-actions">
                            <a class="co-btn co-btn-primary" href="{{ route('login') }}"><span class="icon icon-log-in" aria-hidden="true"></span>Se connecter</a>
                            <a class="co-btn co-btn-ghost" href="{{ route('registration') }}"><span class="icon icon-user-round-plus" aria-hidden="true"></span>Créer un compte</a>
                        </div>
                    </div>
                @endguest

                <ul class="co-trust">
                    <li><span class="icon icon-shield-check" aria-hidden="true"></span>Paiement chiffré et sécurisé</li>
                    <li><span class="icon icon-badge-check" aria-hidden="true"></span>Accès activé après confirmation</li>
                    <li><span class="icon icon-headset" aria-hidden="true"></span>Aide par WhatsApp</li>
                </ul>

                <p class="co-policy">
                    <span class="icon icon-info" aria-hidden="true"></span>
                    <span>Les conditions d’annulation sont précisées dans la <a href="{{ route('page', 'politique-de-retour') }}">politique de retour</a>.</span>
                </p>
            </section>
        </div>
    </div>
@endsection
