@extends('layouts.site')

@section('body-class', 'figma-account')
@section('compact-label', 'Retour au site')
@section('compact-link', route('home'))

@section('content')
    <section class="auth-section">
        <div class="container auth-grid">
            <div class="auth-card">
                <h1>Créer un compte</h1>
                <p class="auth-sub">Déjà inscrit ? <a class="text-link" href="{{ route('login') }}">Se connecter</a></p>

                <form method="POST" action="{{ route('registration.store') }}" class="auth-form" novalidate>
                    @csrf

                    @if ($errors->any())
                        <div class="form-alert" role="alert">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="field">
                        <label for="name">Nom complet</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Ex. : Marie Tremblay" autocomplete="name" required autofocus>
                    </div>

                    <div class="field">
                        <label for="email">Adresse e-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nom@exemple.com" autocomplete="email" required>
                    </div>

                    <div class="field">
                        <label for="phone">Téléphone <span class="field-optional">(facultatif)</span></label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="Ex. : +1 514 555 0123" autocomplete="tel">
                    </div>

                    <div class="field">
                        <label for="referral_code">Code de parrainage <span class="field-optional">(facultatif)</span></label>
                        <input id="referral_code" name="referral_code" type="text" value="{{ old('referral_code', $referralCode ?? '') }}" placeholder="Ex. : ABCD2345" autocomplete="off" maxlength="20">
                    </div>

                    <x-auth-password
                        name="password"
                        label="Mot de passe"
                        autocomplete="new-password"
                        :minimum="$passwordMinimum"
                        :help="$passwordMinimum.' caractères minimum, dont une lettre et un chiffre.'"
                    />

                    <x-auth-password
                        name="password_confirmation"
                        label="Confirmer le mot de passe"
                        autocomplete="new-password"
                    />

                    <label class="checkbox-field">
                        <input type="checkbox" name="terms" value="1" @checked(old('terms'))>
                        <span>J’accepte les <a class="text-link" href="{{ route('page', 'mentions-legales-et-cgu') }}">conditions d’utilisation</a>, la <a class="text-link" href="{{ route('page', 'politique-de-confidentialite') }}">politique de confidentialité</a> et la <a class="text-link" href="{{ route('page', 'politique-de-retour') }}">politique de remboursement et d’annulation</a>.</span>
                    </label>

                    <button class="button auth-submit" type="submit">Créer mon compte</button>
                </form>
                <p class="auth-note">Votre compte fonctionne sur un seul appareil à la fois.</p>
            </div>
            @include('partials.account-illustration', ['accountTitle' => 'Créez votre espace de préparation', 'accountText' => 'Suivez vos résultats, reprenez un test interrompu et gérez votre forfait.'])
        </div>
    </section>
@endsection
