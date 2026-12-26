@extends('layouts.member')

@section('content')
    <header class="member-heading account-heading">
        <div>
            <h1>Mon compte</h1>
            <p>Gérez votre photo, vos coordonnées et votre mot de passe.</p>
        </div>
        <span class="badge badge-success"><span class="icon icon-circle-check" aria-hidden="true"></span>Compte actif</span>
    </header>

    <section class="member-section">
        <div class="portal-account-grid">
            <article class="member-card portal-account-card">
                <div class="member-section-heading">
                    <h2>Profil</h2>
                </div>
                <form method="POST" action="{{ route('member.account.profile') }}" enctype="multipart/form-data" class="portal-form">
                    @csrf

                    <div class="account-avatar-row">
                        <div class="account-avatar-preview">
                            @if ($user->avatarUrl())
                                <img src="{{ $user->avatarUrl() }}" alt="Photo de profil de {{ $user->name }}">
                            @else
                                <span aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}</span>
                            @endif
                        </div>
                        <div class="account-avatar-controls">
                            <label class="account-file-label" for="avatar">Photo de profil</label>
                            <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-help">
                            <p class="field-help" id="avatar-help">JPG, PNG ou WebP, 2 Mo maximum.</p>
                            @if ($user->avatarUrl())
                                <label class="account-remove-avatar"><input type="checkbox" name="remove_avatar" value="1" @checked(old('remove_avatar'))> Retirer la photo actuelle</label>
                            @endif
                        </div>
                    </div>

                    <div class="portal-form-row">
                        <div class="field">
                            <label for="account-name">Nom complet</label>
                            <input id="account-name" name="name" type="text" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="100" required>
                        </div>
                        <div class="field">
                            <label for="account-email">Adresse e-mail</label>
                            <input id="account-email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" maxlength="254" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="account-phone">Téléphone <span class="field-optional">(facultatif)</span></label>
                        <input id="account-phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel" maxlength="30">
                    </div>

                    <div class="portal-form-actions">
                        <button class="button" type="submit"><span class="icon icon-save" aria-hidden="true"></span>Enregistrer le profil</button>
                    </div>
                </form>
            </article>

            <article class="member-card portal-account-card">
                <div class="member-section-heading">
                    <h2>Mot de passe</h2>
                </div>
                <form method="POST" action="{{ route('member.account.password') }}" class="portal-form">
                    @csrf

                    <x-auth-password name="current_password" label="Mot de passe actuel" autocomplete="current-password" />
                    <x-auth-password name="password" label="Nouveau mot de passe" autocomplete="new-password" :minimum="6" help="6 caractères minimum, dont une lettre et un chiffre." />
                    <x-auth-password name="password_confirmation" label="Confirmer le nouveau mot de passe" autocomplete="new-password" />

                    <div class="portal-form-actions">
                        <button class="button button-outline" type="submit"><span class="icon icon-key-round" aria-hidden="true"></span>Changer le mot de passe</button>
                    </div>
                </form>
            </article>
        </div>
    </section>
@endsection
