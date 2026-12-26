@extends('layouts.admin')

@section('content')
    <div class="adm-page-head">
        <div>
            <h1>Mon profil</h1>
            <p>Photo, coordonnées et mot de passe du compte administrateur.</p>
        </div>
        <span class="adm-pill pill-success"><span class="adm-dot is-on"></span>Compte actif</span>
    </div>

    <div class="adm-settings">
        <section class="adm-card" aria-labelledby="admin-profile-title">
            <header class="adm-card-head">
                <div class="adm-card-title-icon">
                    @if ($user->avatarUrl())
                        <span class="adm-avatar adm-avatar-lg"><img src="{{ $user->avatarUrl() }}" alt="Photo de profil de {{ $user->name }}"></span>
                    @else
                        <span class="adm-avatar adm-avatar-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    @endif
                    <div><h2 id="admin-profile-title">{{ $user->name }}</h2><p>Administrateur</p></div>
                </div>
            </header>

            <form class="adm-form" method="POST" action="{{ route('admin.account.profile') }}" enctype="multipart/form-data">
                @csrf
                <div class="adm-field adm-field-full">
                    <label for="admin-avatar">Photo de profil</label>
                    <input id="admin-avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="admin-avatar-help">
                    <p class="adm-help" id="admin-avatar-help">JPG, PNG ou WebP, 2 Mo maximum.</p>
                    @if ($user->avatarUrl())
                        <label class="adm-check"><input type="checkbox" name="remove_avatar" value="1" @checked(old('remove_avatar'))> Retirer la photo actuelle</label>
                    @endif
                </div>
                <div class="adm-field adm-field-full">
                    <label for="admin-name">Nom complet</label>
                    <input id="admin-name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="100" required>
                </div>
                <div class="adm-field adm-field-full">
                    <label for="admin-email">Adresse e-mail</label>
                    <input id="admin-email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="254" required>
                </div>
                <div class="adm-field adm-field-full">
                    <label for="admin-phone">Téléphone <span class="adm-optional">(facultatif)</span></label>
                    <input id="admin-phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="30">
                </div>
                <div class="adm-form-actions">
                    <button class="adm-btn adm-btn-primary" type="submit"><span class="icon icon-save" aria-hidden="true"></span>Enregistrer le profil</button>
                </div>
            </form>
        </section>

        <section class="adm-card" aria-labelledby="admin-password-title">
            <header class="adm-card-head">
                <div class="adm-card-title-icon">
                    <span class="adm-kpi-icon tone-navy"><span class="icon icon-key-round" aria-hidden="true"></span></span>
                    <div><h2 id="admin-password-title">Mot de passe</h2><p>Modifiez le mot de passe de connexion.</p></div>
                </div>
            </header>

            <form class="adm-form" method="POST" action="{{ route('admin.account.password') }}">
                @csrf
                <div class="adm-field adm-field-full">
                    <x-auth-password name="current_password" label="Mot de passe actuel" autocomplete="current-password" />
                </div>
                <div class="adm-field adm-field-full">
                    <x-auth-password name="password" label="Nouveau mot de passe" autocomplete="new-password" :minimum="6" help="6 caractères minimum, dont une lettre et un chiffre." />
                </div>
                <div class="adm-field adm-field-full">
                    <x-auth-password name="password_confirmation" label="Confirmer le nouveau mot de passe" autocomplete="new-password" />
                </div>
                <div class="adm-form-actions">
                    <button class="adm-btn adm-btn-primary" type="submit"><span class="icon icon-key-round" aria-hidden="true"></span>Changer le mot de passe</button>
                </div>
            </form>
        </section>
    </div>
@endsection
