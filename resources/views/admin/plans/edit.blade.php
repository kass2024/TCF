@extends('layouts.admin')

@section('content')
    @php
        $nameValue = old('name', $plan->name);
        $currentPrice = number_format($plan->price_cents / 100, 2, ',', '');
        $priceValue = old('price', $currentPrice);
        $durationValue = old('duration_days', $plan->duration_days);
        $currency = strtoupper($plan->currency);
        $category = $groupLabels[$plan->group_key] ?? $plan->group_key;
        $descriptionValue = old('description', $plan->description);
        $featuresValue = old('features', implode("\n", $plan->features ?? []));
    @endphp

    <div class="adm-page-head">
        <div>
            <a class="adm-back" href="{{ route('admin.plans.index') }}"><span class="icon icon-arrow-left" aria-hidden="true"></span>Tous les forfaits</a>
            <h1>Modifier « {{ $plan->name }} »</h1>
            <div class="adm-meta">
                <span><span class="icon icon-layers" aria-hidden="true"></span>{{ $category }}</span>
                <span><span class="icon icon-receipt-text" aria-hidden="true"></span>{{ $plan->sales_count }} vente{{ $plan->sales_count > 1 ? 's' : '' }} confirmée{{ $plan->sales_count > 1 ? 's' : '' }}</span>
                <span><span class="icon icon-users-round" aria-hidden="true"></span>{{ $plan->active_count }} accès actif{{ $plan->active_count > 1 ? 's' : '' }}</span>
                <span class="adm-pill {{ $plan->active ? 'pill-success' : 'pill-danger' }}"><span class="adm-dot {{ $plan->active ? 'is-on' : 'is-off' }}"></span>{{ $plan->active ? 'Actif' : 'Inactif' }}</span>
            </div>
        </div>
    </div>

    <div class="adm-plan-edit">
        <form class="adm-card adm-plan-form-card" method="POST" action="{{ route('admin.plans.update', $plan) }}" data-plan-form>
            @csrf
            @method('PATCH')
            <header class="adm-card-head"><div><h2>Informations du forfait</h2><p>Les modifications s’appliquent aux nouveaux paiements.</p></div></header>

            <div class="adm-form">
                <div class="adm-field adm-field-full">
                    <label for="plan-name">Nom du forfait</label>
                    <input id="plan-name" name="name" type="text" value="{{ is_string($nameValue) ? $nameValue : $plan->name }}" maxlength="255" required @error('name') aria-invalid="true" @enderror data-preview="name">
                    @error('name')<p class="adm-error">{{ $message }}</p>@enderror
                </div>

                <div class="adm-field">
                    <label for="plan-price">Prix</label>
                    <div class="adm-input-affix">
                        <input id="plan-price" name="price" type="text" inputmode="decimal" value="{{ is_string($priceValue) ? $priceValue : $currentPrice }}" maxlength="9" required aria-describedby="plan-price-help" @error('price') aria-invalid="true" @enderror data-preview="price">
                        <span aria-hidden="true">{{ $currency }}</span>
                    </div>
                    @error('price')<p class="adm-error">{{ $message }}</p>@enderror
                    <p class="adm-help" id="plan-price-help">Format 129,99 ou 129.99. Actuel : {{ $currentPrice }} {{ $currency }}.</p>
                </div>

                <div class="adm-field">
                    <label for="plan-duration-days">Durée d’accès</label>
                    <div class="adm-input-affix">
                        <input id="plan-duration-days" name="duration_days" type="number" inputmode="numeric" min="0" max="{{ \App\Models\Plan::MAX_DURATION_DAYS }}" step="1" value="{{ is_scalar($durationValue) ? $durationValue : $plan->duration_days }}" required aria-describedby="plan-duration-help" @error('duration_days') aria-invalid="true" @enderror data-preview="duration">
                        <span aria-hidden="true">jours</span>
                    </div>
                    @error('duration_days')<p class="adm-error">{{ $message }}</p>@enderror
                    <div class="adm-quick-picks" role="group" aria-label="Durées courantes">
                        @foreach ([5, 15, 30, 60, 90, 0] as $days)
                            <button type="button" data-set-duration="{{ $days }}">{{ $days === 0 ? 'Illimité' : $days.' j' }}</button>
                        @endforeach
                    </div>
                    <p class="adm-help" id="plan-duration-help">0 = accès sans limite de durée. Les accès déjà activés gardent leur échéance.</p>
                </div>

                <div class="adm-field adm-field-full">
                    <label for="plan-description">Description</label>
                    <textarea id="plan-description" name="description" rows="3" maxlength="2000" data-preview="description">{{ is_string($descriptionValue) ? $descriptionValue : '' }}</textarea>
                </div>

                <div class="adm-field adm-field-full">
                    <label for="plan-features">Description détaillée / services inclus (une ligne par point)</label>
                    <textarea id="plan-features" name="features" rows="7" data-preview="features">{{ is_string($featuresValue) ? $featuresValue : '' }}</textarea>
                    <p class="adm-help">Chaque ligne s’affiche comme un point sur le site, la page de paiement et l’espace client.</p>
                </div>
            </div>

            <div class="adm-form-actions">
                <a class="adm-btn adm-btn-ghost" href="{{ route('admin.plans.index') }}">Annuler</a>
                <button class="adm-btn adm-btn-primary" type="submit"><span class="icon icon-save" aria-hidden="true"></span>Enregistrer</button>
            </div>
        </form>

        <aside class="adm-plan-preview" aria-label="Aperçu">
            <p class="adm-preview-label"><span class="icon icon-eye" aria-hidden="true"></span>Aperçu sur le site</p>
            <div class="adm-preview-card">
                <span class="adm-preview-tag">{{ $category }}</span>
                <h3 data-preview-out="name">{{ $plan->name }}</h3>
                <p class="adm-preview-price"><span data-preview-out="price">{{ $plan->formatted_price }}</span> <small>{{ $currency }}</small></p>
                <p class="adm-preview-duration"><span class="icon icon-calendar-days" aria-hidden="true"></span><span data-preview-out="duration">{{ $plan->accessDurationLabel() }}</span></p>
                @if ($plan->usage_limit)
                    <p class="adm-preview-duration"><span class="icon icon-ticket-check" aria-hidden="true"></span>{{ $plan->usage_limit }} utilisations</p>
                @endif
                <p class="adm-help" data-preview-out="description">{{ $plan->description }}</p>
                <ul data-preview-out="features">
                    @foreach ($plan->features ?? [] as $feature)
                        <li><span class="icon icon-check" aria-hidden="true"></span>{{ $feature }}</li>
                    @endforeach
                </ul>
                <span class="adm-preview-btn">S’abonner</span>
            </div>
            <p class="adm-help adm-preview-note" data-preview-change hidden><span class="icon icon-info" aria-hidden="true"></span>Modifications non enregistrées</p>
            @if ($plan->active)
                <a class="adm-link" href="{{ route('forfait', $plan->slug) }}" target="_blank" rel="noopener">Ouvrir la page de paiement <span class="icon icon-arrow-up-right" aria-hidden="true"></span></a>
            @endif
        </aside>
    </div>
@endsection
