@extends('layouts.member')

@section('content')
    @php
        $initial = mb_strtoupper(mb_substr(trim($user->name), 0, 1));
        $avatarUrl = $user->avatarUrl();
    @endphp

    <section class="account-hero" aria-labelledby="account-hero-title">
        <div class="account-hero-main">
            <div class="account-hero-avatar">
                @if ($avatarUrl)
                    <img src="{{ $avatarUrl }}" alt="Photo de profil de {{ $user->name }}">
                @else
                    <span aria-hidden="true">{{ $initial }}</span>
                @endif
            </div>
            <div class="account-hero-copy">
                <p class="account-eyebrow"><span class="icon icon-user-round" aria-hidden="true"></span>Espace personnel</p>
                <h1 id="account-hero-title">{{ $user->name }}</h1>
                <p class="account-hero-email">{{ $user->email }}@if ($user->phone) · {{ $user->phone }}@endif</p>
                <div class="account-hero-badges">
                    <span class="account-status-pill"><span class="icon icon-circle-check" aria-hidden="true"></span>Compte actif</span>
                    <span class="account-hero-meta"><span class="icon icon-calendar-days" aria-hidden="true"></span>Membre depuis {{ $user->created_at?->translatedFormat('F Y') }}</span>
                    @if ($enrollment)
                        <span class="account-hero-meta"><span class="icon icon-layers" aria-hidden="true"></span>{{ $enrollment->plan->name }}</span>
                    @endif
                </div>
            </div>
        </div>
        <a class="account-hero-link" href="{{ route('member.plans') }}">Mon forfait <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
    </section>

    <section class="member-section">
        <div class="account-layout">
            <article class="member-card account-card">
                <header class="account-card-head">
                    <span class="portal-tile-icon icon icon-user-round" aria-hidden="true"></span>
                    <div>
                        <h2>Informations personnelles</h2>
                        <p>Votre photo, votre nom et vos coordonnées de contact.</p>
                    </div>
                </header>

                <form method="POST" action="{{ route('member.account.profile') }}" enctype="multipart/form-data" class="portal-form">
                    @csrf

                    <div class="account-photo-block" data-avatar-block>
                        <div class="account-avatar-preview account-avatar-lg" data-avatar-preview>
                            <img data-avatar-image src="{{ $avatarUrl }}" alt="" @if (! $avatarUrl) hidden @endif>
                            <span data-avatar-initial @if ($avatarUrl) hidden @endif aria-hidden="true">{{ $initial }}</span>
                        </div>
                        <div class="account-photo-copy">
                            <h3>Photo de profil</h3>
                            <p>Choisissez une image nette pour personnaliser votre espace.</p>
                            <div class="account-photo-actions">
                                <input class="sr-only" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" data-avatar-input aria-describedby="avatar-help">
                                <label class="button button-outline account-upload-btn" for="avatar">
                                    <span class="icon icon-upload" aria-hidden="true"></span>Choisir une photo
                                </label>
                                <span class="account-file-name" data-avatar-filename>Aucune photo sélectionnée</span>
                                @if ($avatarUrl)
                                    <label class="account-remove-avatar">
                                        <input type="checkbox" name="remove_avatar" value="1" @checked(old('remove_avatar')) data-avatar-remove> Retirer la photo
                                    </label>
                                @endif
                            </div>
                            <p class="account-photo-hint" id="avatar-help">JPG, PNG ou WebP · 8 Mo maximum. La photo s’affiche avant l’enregistrement.</p>
                            @error('avatar')
                                <p class="account-field-error" role="alert"><span class="icon icon-circle-alert" aria-hidden="true"></span>{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="portal-form-row">
                        <div class="field">
                            <label for="account-name">Nom complet</label>
                            <input id="account-name" name="name" type="text" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="100" required @error('name') aria-invalid="true" @enderror>
                            @error('name')<p class="account-field-error" role="alert"><span class="icon icon-circle-alert" aria-hidden="true"></span>{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="account-email">Adresse e-mail</label>
                            <input id="account-email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" maxlength="254" required @error('email') aria-invalid="true" @enderror>
                            @error('email')<p class="account-field-error" role="alert"><span class="icon icon-circle-alert" aria-hidden="true"></span>{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="field">
                        <label for="account-phone">Téléphone <span class="field-optional">(facultatif)</span></label>
                        <input id="account-phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel" maxlength="30" @error('phone') aria-invalid="true" @enderror>
                        @error('phone')<p class="account-field-error" role="alert"><span class="icon icon-circle-alert" aria-hidden="true"></span>{{ $message }}</p>@enderror
                    </div>

                    <div class="portal-form-actions">
                        <button class="button" type="submit"><span class="icon icon-save" aria-hidden="true"></span>Enregistrer les modifications</button>
                    </div>
                </form>
            </article>

            <div class="account-side">
                <article class="member-card account-card">
                    <header class="account-card-head">
                        <span class="portal-tile-icon icon icon-key-round" aria-hidden="true"></span>
                        <div>
                            <h2>Mot de passe</h2>
                            <p>Choisissez un mot de passe sûr et unique.</p>
                        </div>
                    </header>
                    <form method="POST" action="{{ route('member.account.password') }}" class="portal-form">
                        @csrf

                        <x-auth-password name="current_password" label="Mot de passe actuel" autocomplete="current-password" />
                        @error('current_password')<p class="account-field-error" role="alert"><span class="icon icon-circle-alert" aria-hidden="true"></span>{{ $message }}</p>@enderror

                        <x-auth-password name="password" label="Nouveau mot de passe" autocomplete="new-password" :minimum="6" help="6 caractères minimum, dont une lettre et un chiffre." />
                        @error('password')<p class="account-field-error" role="alert"><span class="icon icon-circle-alert" aria-hidden="true"></span>{{ $message }}</p>@enderror

                        <x-auth-password name="password_confirmation" label="Confirmer le nouveau mot de passe" autocomplete="new-password" />

                        <div class="portal-form-actions">
                            <button class="button button-outline" type="submit"><span class="icon icon-key-round" aria-hidden="true"></span>Changer le mot de passe</button>
                        </div>
                    </form>
                </article>

                <article class="member-card account-card account-devices-card">
                    <header class="account-card-head">
                        <span class="portal-tile-icon icon icon-monitor-smartphone" aria-hidden="true"></span>
                        <div>
                            <h2>Appareils connectés</h2>
                            <p>Votre compte est limité à 2 appareils simultanés.</p>
                        </div>
                    </header>
                    <p class="account-devices-count"><strong>{{ $devices->count() }}</strong> / 2 appareils autorisés</p>
                    <ul class="account-device-list">
                        @forelse ($devices as $device)
                            <li>
                                <div class="account-device-info">
                                    <strong>
                                        {{ $device->device_label ?: 'Appareil' }}
                                        @if ($device->isCurrent($currentSessionId))
                                            <span class="badge badge-success">Cet appareil</span>
                                        @endif
                                    </strong>
                                    <small>{{ $device->ip ?: 'IP inconnue' }} · {{ $device->last_seen_at?->diffForHumans() ?? '—' }}</small>
                                </div>
                                @unless ($device->isCurrent($currentSessionId))
                                    <form method="POST" action="{{ route('member.account.devices.destroy', $device) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-link account-device-revoke" type="submit">Déconnecter</button>
                                    </form>
                                @endunless
                            </li>
                        @empty
                            <li><small>Aucun appareil enregistré.</small></li>
                        @endforelse
                    </ul>
                </article>

                <article class="member-card account-card account-summary-card">
                    <h2>Résumé du compte</h2>
                    <dl class="account-summary">
                        <div><dt>Statut</dt><dd><span class="badge badge-success">Compte actif</span></dd></div>
                        <div><dt>Forfait</dt><dd>{{ $enrollment?->plan->name ?? 'Aucun forfait actif' }}</dd></div>
                        <div><dt>Membre depuis</dt><dd>{{ $user->created_at?->translatedFormat('d F Y') }}</dd></div>
                        <div><dt>Adresse e-mail</dt><dd>{{ $user->email }}</dd></div>
                    </dl>
                    <div class="account-summary-links">
                        <a class="text-link" href="{{ route('member.billing') }}">Voir mes factures <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                        <a class="text-link" href="{{ route('member.referrals') }}">Mon parrainage <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                    </div>
                </article>
            </div>
        </div>
    </section>
@endsection
