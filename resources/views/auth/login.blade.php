@extends('layouts.site')

@section('content')
    <section class="auth-section">
        <div class="container auth-grid">
            <div class="auth-intro">
                <p class="eyebrow">Espace membre</p>
                <h1>Reprenez votre préparation.</h1>
                <p>Vos tests, vos résultats et vos corrigés vous attendent. Une seule connexion est autorisée : si vous ouvrez votre compte sur un autre appareil, la session précédente se ferme automatiquement.</p>
                <ul class="auth-points">
                    <li><span class="icon icon-check" aria-hidden="true"></span> Tests de compréhension orale et écrite</li>
                    <li><span class="icon icon-check" aria-hidden="true"></span> Résultats et corrigés détaillés</li>
                    <li><span class="icon icon-check" aria-hidden="true"></span> Suivi de vos forfaits et de vos accès</li>
                </ul>
            </div>

            <div class="auth-card">
                <h2>Se connecter</h2>
                <p class="auth-sub">Pas encore de compte ? <a class="text-link" href="{{ route('registration') }}">Créer un compte</a></p>

                <form method="POST" action="{{ route('login.store') }}" class="auth-form" novalidate>
                    @csrf

                    @if ($errors->any())
                        <div class="form-alert" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <div class="field">
                        <label for="email">Adresse e-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                    </div>

                    <div class="field">
                        <label for="password">Mot de passe</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required>
                    </div>

                    <button class="button auth-submit" type="submit">Se connecter</button>
                </form>

                <p class="auth-note">Mot de passe oublié ? Écrivez à info@reussir-tcfcanada.com pour réinitialiser vos identifiants.</p>
            </div>
        </div>
    </section>
@endsection
