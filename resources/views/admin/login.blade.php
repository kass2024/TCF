@extends('layouts.admin')

@section('sign-in')
    <div class="adm-auth-split">
        <aside class="adm-auth-brand">
            <img class="adm-auth-logo" src="{{ asset('media/design/figma-logo.webp') }}" alt="Réussir TCF-TEF Canada" width="520" height="164">
            <div>
                <h2>Espace d’administration</h2>
                <p>Clients, paiements, inscriptions et banque de tests, réunis au même endroit.</p>
            </div>
            <ul>
                <li><span class="icon icon-shield-check" aria-hidden="true"></span>Accès réservé aux administrateurs</li>
                <li><span class="icon icon-library" aria-hidden="true"></span>Banque de questions avec images et audios</li>
                <li><span class="icon icon-receipt-text" aria-hidden="true"></span>Suivi Dodo Payments et MoPay</li>
            </ul>
        </aside>

        <section class="adm-auth-card">
            <img class="adm-auth-logo-dark" src="{{ asset('media/design/figma-logo.webp') }}" alt="Réussir TCF-TEF Canada" width="520" height="164">
            <h1>Connexion administrateur</h1>
            @auth
                <p class="adm-muted">Vous êtes connecté à un compte candidat. Déconnectez-vous pour utiliser votre compte administrateur.</p>
                <form method="POST" action="{{ route('logout', ['vers' => 'administration']) }}" class="adm-form">
                    @csrf
                    <button class="adm-btn adm-btn-primary adm-btn-block" type="submit">Changer de compte</button>
                </form>
            @else
                <p class="adm-muted">Saisissez vos identifiants pour continuer.</p>
                <form method="POST" action="{{ route('admin.login.store') }}" class="adm-form auth-form">
                    @csrf
                    @if ($errors->any())
                        <div class="adm-banner is-danger" role="alert"><span class="icon icon-circle-alert" aria-hidden="true"></span><div><p>{{ $errors->first() }}</p></div></div>
                    @endif
                    <div class="field adm-field adm-field-full">
                        <label for="admin-email">Adresse e-mail</label>
                        <input id="admin-email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    </div>
                    <div class="adm-field-full">
                        <x-auth-password name="password" label="Mot de passe" autocomplete="current-password" />
                    </div>
                    <p class="adm-auth-note adm-field-full"><a class="adm-link" href="{{ route('password.request') }}">Mot de passe oublié ?</a></p>
                    <button class="adm-btn adm-btn-primary adm-btn-block adm-field-full" type="submit"><span class="icon icon-log-in" aria-hidden="true"></span>Accéder au tableau de bord</button>
                </form>
                <p class="adm-auth-note"><a class="adm-link" href="{{ route('login') }}">Connexion candidat</a> · <a class="adm-link" href="{{ route('home') }}">Retour au site</a></p>
            @endauth
        </section>
    </div>
@endsection
