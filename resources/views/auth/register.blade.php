@extends('layouts.site')

@section('content')
    <section class="auth-section">
        <div class="container auth-grid">
            <div class="auth-intro">
                <p class="eyebrow">Nouveau compte</p>
                <h1>Créez votre espace de préparation.</h1>
                <p>Un compte vous permet de suivre vos résultats, de reprendre un test interrompu et de gérer votre forfait. Votre connexion est liée à un seul appareil à la fois.</p>
                <ul class="auth-points">
                    <li><span class="icon icon-check" aria-hidden="true"></span> Progression enregistrée automatiquement</li>
                    <li><span class="icon icon-check" aria-hidden="true"></span> Corrigés et explications après chaque test</li>
                    <li><span class="icon icon-check" aria-hidden="true"></span> Paiement sécurisé par Stripe</li>
                </ul>
            </div>

            <div class="auth-card">
                <h2>Créer un compte</h2>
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
                        <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus>
                    </div>

                    <div class="field">
                        <label for="email">Adresse e-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                    </div>

                    <div class="field">
                        <label for="phone">Téléphone <span class="field-optional">(facultatif)</span></label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel">
                    </div>

                    <div class="field">
                        <label for="password">Mot de passe</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" required>
                        <p class="field-help">10 caractères minimum, avec au moins une lettre et un chiffre.</p>
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirmer le mot de passe</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    </div>

                    <label class="checkbox-field">
                        <input type="checkbox" name="terms" value="1" @checked(old('terms'))>
                        <span>J’accepte les <a class="text-link" href="{{ route('page', 'mentions-legales-et-cgu') }}">conditions générales</a> et la <a class="text-link" href="{{ route('page', 'politique-de-confidentialite') }}">politique de confidentialité</a>.</span>
                    </label>

                    <button class="button auth-submit" type="submit">Créer mon compte</button>
                </form>
            </div>
        </div>
    </section>
@endsection
