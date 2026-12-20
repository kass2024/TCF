@extends('layouts.site')

@section('body-class', 'figma-account')
@section('compact-label', 'Retour au site')
@section('compact-link', route('home'))

@section('content')
    <section class="auth-section">
        <div class="container auth-grid">
            <div class="auth-card">
                <h1>Se connecter</h1>
                <p class="auth-sub">Pas encore de compte ? <a class="text-link" href="{{ route('registration') }}">Créer un compte</a></p>

                <form method="POST" action="{{ route('login.store') }}" class="auth-form" novalidate>
                    @csrf

                    @if ($errors->any())
                        <div class="form-alert" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <div class="field">
                        <label for="email">Adresse e-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nom@exemple.com" autocomplete="email" required autofocus>
                    </div>

                    <x-auth-password name="password" label="Mot de passe" autocomplete="current-password" />

                    <details class="account-help">
                        <summary>Mot de passe oublié ?</summary>
                        <p>Écrivez à <a class="text-link" href="mailto:{{ config('tcf.email') }}">{{ config('tcf.email') }}</a> pour réinitialiser vos identifiants.</p>
                    </details>
                    <button class="button auth-submit" type="submit">Se connecter</button>
                </form>

                <p class="auth-note">Une seule connexion est autorisée. Si vous ouvrez votre compte sur un autre appareil, la session précédente se ferme automatiquement.</p>
            </div>
            @include('partials.account-illustration', ['accountTitle' => 'Reprenez votre préparation', 'accountText' => 'Vos tests, vos résultats et vos corrigés vous attendent.'])
        </div>
    </section>
@endsection
