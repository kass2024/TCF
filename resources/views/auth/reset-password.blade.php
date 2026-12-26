@extends('layouts.site')

@section('body-class', 'figma-account')
@section('compact-label', 'Retour au site')
@section('compact-link', route('home'))

@section('content')
    <section class="auth-section">
        <div class="container auth-grid">
            <div class="auth-card">
                <h1>Réinitialiser le mot de passe</h1>
                <p class="auth-sub">Choisissez un nouveau mot de passe pour votre compte.</p>

                <form method="POST" action="{{ route('password.update') }}" class="auth-form" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    @if ($errors->any())
                        <div class="form-alert" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <div class="field">
                        <label for="email">Adresse e-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" placeholder="nom@exemple.com" autocomplete="email" required>
                    </div>

                    <x-auth-password name="password" label="Nouveau mot de passe" autocomplete="new-password" :minimum="6" help="6 caractères minimum, dont une lettre et un chiffre." />
                    <x-auth-password name="password_confirmation" label="Confirmer le mot de passe" autocomplete="new-password" />

                    <button class="button auth-submit" type="submit">Enregistrer le mot de passe</button>
                </form>

                <p class="auth-note"><a class="text-link" href="{{ route('login') }}">Retour à la connexion</a> · <a class="text-link" href="{{ route('admin.login') }}">Connexion administrateur</a></p>
            </div>
            @include('partials.account-illustration', ['accountTitle' => 'Sécurisez votre compte', 'accountText' => 'Choisissez un mot de passe robuste que vous n’utilisez pas ailleurs.'])
        </div>
    </section>
@endsection
