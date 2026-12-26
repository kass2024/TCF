@extends('layouts.site')

@section('body-class', 'figma-account')
@section('compact-label', 'Retour au site')
@section('compact-link', route('home'))

@section('content')
    <section class="auth-section">
        <div class="container auth-grid">
            <div class="auth-card">
                <h1>Mot de passe oublié</h1>
                <p class="auth-sub">Saisissez votre adresse e-mail pour recevoir un lien de réinitialisation.</p>

                <form method="POST" action="{{ route('password.email') }}" class="auth-form" novalidate>
                    @csrf

                    @if ($errors->any())
                        <div class="form-alert" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <div class="field">
                        <label for="email">Adresse e-mail</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nom@exemple.com" autocomplete="email" required autofocus>
                    </div>

                    <button class="button auth-submit" type="submit">Envoyer le lien</button>
                </form>

                <p class="auth-note"><a class="text-link" href="{{ route('login') }}">Retour à la connexion</a> · <a class="text-link" href="{{ route('admin.login') }}">Connexion administrateur</a></p>
            </div>
            @include('partials.account-illustration', ['accountTitle' => 'Retrouvez votre espace', 'accountText' => 'Un lien sécurisé vous permet de définir un nouveau mot de passe.'])
        </div>
    </section>
@endsection
