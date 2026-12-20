@extends('layouts.admin')

@section('content')
    @php
        $nameValue = old('name', $plan->name);
        $priceValue = old('price', $plan->price_cents ? number_format($plan->price_cents / 100, 2, ',', '') : '99,99');
        $lessonsValue = old('lessons_count', $plan->lessons_count ?? 4);
        $minutesValue = old('lesson_minutes', $plan->lesson_minutes ?? 60);
        $validityValue = old('duration_days', $plan->duration_days ?? 30);
        $descriptionValue = old('description', $plan->description);
        $featuresValue = old('features', implode("\n", $plan->features ?? []));
        $sortValue = old('sort', $plan->sort ?? 0);
        $popularValue = old('popular', $plan->popular ?? false);
        $activeValue = old('active', $plan->active ?? true);
    @endphp

    <div class="adm-page-head">
        <div>
            <a class="adm-back" href="{{ route('admin.formation-plans.index') }}"><span class="icon icon-arrow-left" aria-hidden="true"></span>Tous les forfaits Formation</a>
            <h1>{{ $editing ? 'Modifier — '.$plan->name : 'Créer un forfait Formation' }}</h1>
            <p>Les modifications concernent les nouvelles ventes. Les clients existants conservent leur prix, leurs cours restants et leur date d’expiration.</p>
        </div>
        @if ($editing)
            <div class="adm-meta">
                <span><span class="icon icon-receipt-text" aria-hidden="true"></span>{{ $plan->sales_count }} vente{{ $plan->sales_count > 1 ? 's' : '' }}</span>
                <span><span class="icon icon-users-round" aria-hidden="true"></span>{{ $plan->active_count }} accès actif{{ $plan->active_count > 1 ? 's' : '' }}</span>
                <span class="adm-pill {{ $plan->active ? 'pill-success' : 'pill-danger' }}"><span class="adm-dot {{ $plan->active ? 'is-on' : 'is-off' }}"></span>{{ $plan->active ? 'Actif' : 'Inactif' }}</span>
            </div>
        @endif
    </div>

    <div class="adm-plan-edit">
        <form class="adm-card adm-plan-form-card" method="POST" action="{{ $editing ? route('admin.formation-plans.update', $plan) : route('admin.formation-plans.store') }}" data-formation-form>
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif
            <header class="adm-card-head"><div><h2>Informations du forfait</h2><p>Nom, prix, cours, validité et services inclus.</p></div></header>

            <div class="adm-form">
                <div class="adm-field adm-field-full">
                    <label for="fp-name">Nom du forfait</label>
                    <input id="fp-name" name="name" type="text" value="{{ is_string($nameValue) ? $nameValue : '' }}" maxlength="255" required data-fp-input="name">
                </div>
                <div class="adm-field">
                    <label for="fp-price">Prix</label>
                    <div class="adm-input-affix">
                        <input id="fp-price" name="price" type="text" inputmode="decimal" value="{{ is_string($priceValue) ? $priceValue : '' }}" maxlength="9" required data-fp-input="price">
                        <span aria-hidden="true">CAD</span>
                    </div>
                </div>
                <div class="adm-field">
                    <label for="fp-lessons">Nombre de cours particuliers</label>
                    <div class="adm-input-affix">
                        <input id="fp-lessons" name="lessons_count" type="number" min="1" max="100" step="1" value="{{ is_scalar($lessonsValue) ? $lessonsValue : 4 }}" required data-fp-input="lessons">
                        <span aria-hidden="true">cours</span>
                    </div>
                </div>
                <div class="adm-field">
                    <label for="fp-minutes">Durée d’un cours</label>
                    <div class="adm-input-affix">
                        <input id="fp-minutes" name="lesson_minutes" type="number" min="15" max="240" step="1" value="{{ is_scalar($minutesValue) ? $minutesValue : 60 }}" required data-fp-input="minutes">
                        <span aria-hidden="true">minutes</span>
                    </div>
                </div>
                <div class="adm-field">
                    <label for="fp-days">Validité du forfait</label>
                    <div class="adm-input-affix">
                        <input id="fp-days" name="duration_days" type="number" min="1" max="{{ \App\Models\Plan::MAX_DURATION_DAYS }}" step="1" value="{{ is_scalar($validityValue) ? $validityValue : 30 }}" required data-fp-input="days">
                        <span aria-hidden="true">jours</span>
                    </div>
                </div>
                <div class="adm-field">
                    <label for="fp-sort">Ordre d’affichage</label>
                    <input id="fp-sort" name="sort" type="number" min="0" max="65535" step="1" value="{{ is_scalar($sortValue) ? $sortValue : 0 }}">
                    <p class="adm-help">Plus petit = affiché en premier sur le site.</p>
                </div>
                <div class="adm-field adm-field-full">
                    <label for="fp-description">Description</label>
                    <textarea id="fp-description" name="description" rows="3" maxlength="2000" data-fp-input="description">{{ is_string($descriptionValue) ? $descriptionValue : '' }}</textarea>
                </div>
                <div class="adm-field adm-field-full">
                    <label for="fp-features">Services inclus (un par ligne)</label>
                    <textarea id="fp-features" name="features" rows="6" data-fp-input="features">{{ is_string($featuresValue) ? $featuresValue : '' }}</textarea>
                </div>
                <div class="adm-field">
                    <label class="adm-check"><input type="checkbox" name="popular" value="1" @checked((bool) $popularValue) data-fp-input="popular"> Afficher le badge « LE PLUS POPULAIRE »</label>
                </div>
                <div class="adm-field">
                    <input type="hidden" name="active" value="0">
                    <label class="adm-check"><input type="checkbox" name="active" value="1" @checked((bool) $activeValue)> Forfait actif et visible sur le site</label>
                </div>
            </div>

            <div class="adm-form-actions">
                <a class="adm-btn adm-btn-ghost" href="{{ route('admin.formation-plans.index') }}">Annuler</a>
                <button class="adm-btn adm-btn-primary" type="submit"><span class="icon icon-save" aria-hidden="true"></span>{{ $editing ? 'Enregistrer les modifications' : 'Créer le forfait' }}</button>
            </div>
        </form>

        <aside class="adm-plan-preview" aria-label="Aperçu du forfait Formation">
            <p class="adm-preview-label"><span class="icon icon-eye" aria-hidden="true"></span>Aperçu sur le site</p>
            <article class="fp-card {{ $popularValue ? 'is-popular' : '' }}" data-fp-preview>
                <span class="fp-badge" data-fp-preview-badge @if (! $popularValue) hidden @endif>LE PLUS POPULAIRE</span>
                <p class="fp-kicker">Formation individuelle avec un professeur</p>
                <h3 class="fp-name" data-fp-preview="name">{{ $nameValue ?: 'Nom du forfait' }}</h3>
                <p class="fp-price"><span aria-hidden="true">$</span><strong aria-hidden="true">{{ explode(',', (string) $priceValue)[0] ?? '99' }}</strong><span aria-hidden="true">,{{ explode(',', (string) $priceValue)[1] ?? '99' }}</span><small>CAD</small></p>
                <p class="fp-description" data-fp-preview="description">{{ $descriptionValue }}</p>
                <ul class="fp-meta">
                    <li><span class="icon icon-calendar-check" aria-hidden="true"></span><strong><span data-fp-preview="lessons">{{ $lessonsValue }}</span> cours particuliers</strong></li>
                    <li><span class="icon icon-clock" aria-hidden="true"></span><span data-fp-preview="minutes">{{ $minutesValue }}</span> minutes par cours</li>
                    <li><span class="icon icon-calendar-days" aria-hidden="true"></span>Valable <span data-fp-preview="days">{{ $validityValue }}</span> jours</li>
                </ul>
                <ul class="fp-features" data-fp-preview="features">
                    @foreach (array_filter(array_map('trim', preg_split('/\R/', (string) $featuresValue) ?: [])) as $feature)
                        <li><span class="icon icon-check" aria-hidden="true"></span>{{ $feature }}</li>
                    @endforeach
                </ul>
                <span class="fp-cta">Choisir ce forfait <span class="icon icon-arrow-right" aria-hidden="true"></span></span>
            </article>
            <p class="adm-help adm-preview-note">Cet aperçu correspond à l’affichage public du forfait Formation.</p>
            @if ($editing && $plan->active)
                <a class="adm-link" href="{{ route('forfait', $plan->slug) }}" target="_blank" rel="noopener">Ouvrir la page de paiement <span class="icon icon-arrow-up-right" aria-hidden="true"></span></a>
            @endif
        </aside>
    </div>

    <script>
        (() => {
            const form = document.querySelector('[data-formation-form]');
            if (!form) return;
            const input = (name) => form.querySelector(`[data-fp-input="${name}"]`);
            const out = (name) => document.querySelector(`[data-fp-preview="${name}"]`);
            const update = () => {
                out('name').textContent = input('name').value || 'Nom du forfait';
                const parts = (input('price').value || '').replace('.', ',').split(',');
                const card = document.querySelector('[data-fp-preview]');
                if (card) {
                    const strong = card.querySelector('.fp-price strong');
                    const spans = card.querySelectorAll('.fp-price > span');
                    if (strong) strong.textContent = parts[0] || '0';
                    if (spans[1]) spans[1].textContent = ',' + (parts[1] || '00');
                }
                out('description').textContent = input('description').value || '';
                out('description').hidden = !input('description').value;
                out('lessons').textContent = input('lessons').value || '0';
                out('minutes').textContent = input('minutes').value || '60';
                out('days').textContent = input('days').value || '30';
                const list = out('features');
                list.innerHTML = '';
                input('features').value.split(/\r?\n/).map((line) => line.trim()).filter(Boolean).forEach((feature) => {
                    const li = document.createElement('li');
                    const icon = document.createElement('span');
                    icon.className = 'icon icon-check';
                    icon.setAttribute('aria-hidden', 'true');
                    li.append(icon, document.createTextNode(feature));
                    list.append(li);
                });
                const popular = input('popular').checked;
                card?.classList.toggle('is-popular', popular);
                const badge = document.querySelector('[data-fp-preview-badge]');
                if (badge) badge.hidden = !popular;
            };
            form.addEventListener('input', update);
            form.addEventListener('change', update);
            update();
        })();
    </script>
@endsection
