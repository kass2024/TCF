@extends('layouts.admin')

@section('sign-in')
    <section class="admin-login-panel">
        <a class="admin-brand" href="{{ route('home') }}">
            <span class="admin-brand-icon icon icon-shield-check" aria-hidden="true"></span>
            <span><strong>Réussir TCF Canada</strong><small>Administration</small></span>
        </a>

        <div class="admin-login-card">
            <h1>Connexion administrateur</h1>
            @auth
                <p class="auth-sub">Vous êtes connecté à un compte candidat. Déconnectez-vous pour utiliser votre compte administrateur.</p>
                <form method="POST" action="{{ route('logout', ['vers' => 'administration']) }}" class="auth-form">
                    @csrf
                    <button class="button auth-submit" type="submit">Changer de compte</button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.login.store') }}" class="auth-form">
                    @csrf
                    @if ($errors->any())
                        <p class="form-alert" role="alert">{{ $errors->first() }}</p>
                    @endif
                    <div class="field">
                        <label for="admin-email">Adresse e-mail</label>
                        <input id="admin-email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    </div>
                    <x-auth-password name="password" label="Mot de passe" autocomplete="current-password" />
                    <button class="button auth-submit" type="submit">Accéder au tableau de bord</button>
                </form>
                <p class="auth-note"><a class="text-link" href="{{ route('login') }}">Connexion candidat</a></p>
            @endauth
        </div>
    </section>
@endsection
