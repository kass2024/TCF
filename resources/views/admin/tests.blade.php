@extends('layouts.admin')

@section('content')
    @php
        $view = request('view') === 'catalogue' ? 'catalogue' : 'attempts';
    @endphp

    <div class="adm-page-head">
        <div>
            <h1>{{ $view === 'catalogue' ? 'Banque de tests' : 'Tentatives' }}</h1>
            <p>
                @if ($view === 'catalogue')
                    {{ number_format($totalQuestionCount, 0, ',', ' ') }} questions dans {{ number_format($totalSeries, 0, ',', ' ') }} séries. Filtrez, sélectionnez, puis modifiez par lots.
                @else
                    Consultez les tentatives et retrouvez le forfait qui a autorisé chaque passage.
                @endif
            </p>
        </div>
        @if ($view === 'catalogue')
            <a class="adm-btn adm-btn-primary" href="{{ route('admin.tests.new') }}"><span class="icon icon-plus" aria-hidden="true"></span>Nouvelle série</a>
        @endif
    </div>

    @if ($view === 'attempts')
        <section class="adm-card adm-card-flush">
            <form method="GET" action="{{ route('admin.tests') }}" class="adm-toolbar" data-live-search="attempts-results">
                <label class="adm-search">
                    <span class="icon icon-search" aria-hidden="true"></span>
                    <input name="q" type="search" value="{{ $search }}" placeholder="Nom ou e-mail du candidat…" aria-label="Rechercher un candidat" autocomplete="off">
                    <span class="adm-spinner" aria-hidden="true"></span>
                </label>
                <div class="adm-select adm-select-wide">
                    <select name="test" aria-label="Test">
                        <option value="">Tous les tests</option>
                        @foreach ($tests as $test)
                            <option value="{{ $test->id }}" @selected($testId === $test->id)>{{ $test->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="adm-select">
                    <select name="plan" aria-label="Forfait">
                        <option value="">Tous les forfaits</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected($planId === $plan->id)>{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="adm-segment" role="group" aria-label="Statut">
                    @foreach (['' => 'Tous', 'in_progress' => 'En cours', 'submitted' => 'Terminés'] as $value => $label)
                        <label><input type="radio" name="status" value="{{ $value }}" @checked($status === $value)><span>{{ $label }}</span></label>
                    @endforeach
                </div>
                @if ($paymentId > 0)<input type="hidden" name="payment" value="{{ $paymentId }}">@endif
                <button class="adm-btn adm-btn-primary adm-nojs" type="submit">Filtrer</button>
            </form>
            @if ($paymentId > 0)
                <p class="adm-filter-note"><span class="icon icon-filter" aria-hidden="true"></span>Filtre actif · paiement nº {{ $paymentId }} <a class="adm-link" href="{{ route('admin.tests') }}">Tout afficher</a></p>
            @endif
            <div id="attempts-results" data-live-results aria-live="polite">
                @include('admin.attempt-table')
                {{ $attempts->links('admin.partials.pagination') }}
            </div>
        </section>
    @else
        @php
            $catalogParams = array_filter([
                'view' => 'catalogue',
                'bank_q' => $catalogSearch,
                'bank_skill' => $catalogSkills,
                'bank_state' => $catalogStates,
                'bank_access' => $catalogAccess,
                'bank_source' => $catalogSources,
                'bank_view' => $catalogView === 'all' ? null : $catalogView,
                'bank_sort' => $catalogSort === 'default' ? null : $catalogSort,
            ], fn ($value) => $value !== null && $value !== '' && $value !== []);
            $hasActiveFilters = $catalogSearch !== '' || $catalogSkills !== [] || $catalogStates !== [] || $catalogAccess !== [] || $catalogSources !== [] || $catalogView !== 'all';
            $clearCatalogUrl = route('admin.tests', ['view' => 'catalogue']);
        @endphp

        <section class="adm-catalogue-layout" id="catalogue">
            <form id="catalogue-filters" method="GET" action="{{ route('admin.tests') }}" class="adm-card adm-catalogue-filters" data-live-search="catalogue-results">
                <input type="hidden" name="view" value="catalogue">
                <div class="adm-catalogue-filter-head">
                    <h2>Filtres</h2>
                    <a href="{{ $clearCatalogUrl }}" class="adm-catalogue-clear">Effacer</a>
                </div>

                <fieldset class="adm-filter-group">
                    <legend>Épreuve</legend>
                    @foreach ($skillOptions as $value => $label)
                        <label class="adm-filter-option">
                            <input type="checkbox" name="bank_skill[]" value="{{ $value }}" @checked(in_array($value, $catalogSkills, true))>
                            <span class="adm-filter-box" aria-hidden="true"></span>
                            <span class="adm-filter-label">{{ $label }}</span>
                            <span class="adm-filter-count">{{ number_format($skillCounts[$value] ?? 0, 0, ',', ' ') }}</span>
                        </label>
                    @endforeach
                </fieldset>

                <fieldset class="adm-filter-group">
                    <legend>État</legend>
                    @foreach ($stateOptions as $value => $label)
                        <label class="adm-filter-option">
                            <input type="checkbox" name="bank_state[]" value="{{ $value }}" @checked(in_array($value, $catalogStates, true))>
                            <span class="adm-filter-box" aria-hidden="true"></span>
                            <span class="adm-filter-label">{{ $label }}</span>
                            <span class="adm-filter-count">{{ number_format($stateCounts[$value] ?? 0, 0, ',', ' ') }}</span>
                        </label>
                    @endforeach
                </fieldset>

                <fieldset class="adm-filter-group">
                    <legend>Accès</legend>
                    @foreach ($accessOptions as $value => $label)
                        <label class="adm-filter-option">
                            <input type="checkbox" name="bank_access[]" value="{{ $value }}" @checked(in_array($value, $catalogAccess, true))>
                            <span class="adm-filter-box" aria-hidden="true"></span>
                            <span class="adm-filter-label">{{ $label }}</span>
                            <span class="adm-filter-count">{{ number_format($accessCounts[$value] ?? 0, 0, ',', ' ') }}</span>
                        </label>
                    @endforeach
                </fieldset>

                <fieldset class="adm-filter-group">
                    <legend>Source</legend>
                    @foreach ($sourceOptions as $value => $label)
                        <label class="adm-filter-option">
                            <input type="checkbox" name="bank_source[]" value="{{ $value }}" @checked(in_array($value, $catalogSources, true))>
                            <span class="adm-filter-box" aria-hidden="true"></span>
                            <span class="adm-filter-label">{{ $label }}</span>
                            <span class="adm-filter-count">{{ number_format($sourceCounts[$value] ?? 0, 0, ',', ' ') }}</span>
                        </label>
                    @endforeach
                </fieldset>

                <noscript><button class="adm-btn adm-btn-primary" type="submit">Appliquer les filtres</button></noscript>
            </form>

            <div class="adm-catalogue-results">
                <div class="adm-catalogue-toolbar">
                    <label class="adm-bank-search">
                        <span class="icon icon-search" aria-hidden="true"></span>
                        <input form="catalogue-filters" name="bank_q" type="search" value="{{ $catalogSearch }}" placeholder="Rechercher une série par nom ou numéro" aria-label="Rechercher une série" autocomplete="off">
                    </label>
                    <label class="adm-bank-sort">
                        <select form="catalogue-filters" name="bank_sort" aria-label="Trier les séries">
                            <option value="default" @selected($catalogSort === 'default')>Trier : banque pCloud</option>
                            <option value="recent" @selected($catalogSort === 'recent')>Trier : plus récentes</option>
                            <option value="oldest" @selected($catalogSort === 'oldest')>Trier : plus anciennes</option>
                            <option value="title" @selected($catalogSort === 'title')>Trier : titre A–Z</option>
                        </select>
                    </label>
                </div>

                <div id="catalogue-results" data-live-results aria-live="polite">
                    <div class="adm-active-filters">
                        @if ($catalogSearch !== '')
                            @php
                                $withoutSearch = $catalogParams;
                                unset($withoutSearch['bank_q']);
                            @endphp
                            <a class="adm-filter-chip" href="{{ route('admin.tests', $withoutSearch) }}">{{ $catalogSearch }} <span aria-hidden="true">×</span><span class="sr-only">Retirer la recherche</span></a>
                        @endif
                        @foreach ($catalogSkills as $value)
                            @php
                                $withoutSkill = $catalogParams;
                                $remaining = array_values(array_diff($catalogSkills, [$value]));
                                if ($remaining === []) {
                                    unset($withoutSkill['bank_skill']);
                                } else {
                                    $withoutSkill['bank_skill'] = $remaining;
                                }
                            @endphp
                            <a class="adm-filter-chip" href="{{ route('admin.tests', $withoutSkill) }}">{{ $skillOptions[$value] ?? $value }} <span aria-hidden="true">×</span><span class="sr-only">Retirer ce filtre</span></a>
                        @endforeach
                        @foreach ($catalogStates as $value)
                            @php
                                $withoutState = $catalogParams;
                                $remaining = array_values(array_diff($catalogStates, [$value]));
                                if ($remaining === []) {
                                    unset($withoutState['bank_state']);
                                } else {
                                    $withoutState['bank_state'] = $remaining;
                                }
                            @endphp
                            <a class="adm-filter-chip" href="{{ route('admin.tests', $withoutState) }}">{{ $stateOptions[$value] ?? $value }} <span aria-hidden="true">×</span><span class="sr-only">Retirer ce filtre</span></a>
                        @endforeach
                        @foreach ($catalogAccess as $value)
                            @php
                                $withoutAccess = $catalogParams;
                                $remaining = array_values(array_diff($catalogAccess, [$value]));
                                if ($remaining === []) {
                                    unset($withoutAccess['bank_access']);
                                } else {
                                    $withoutAccess['bank_access'] = $remaining;
                                }
                            @endphp
                            <a class="adm-filter-chip" href="{{ route('admin.tests', $withoutAccess) }}">{{ $accessOptions[$value] ?? $value }} <span aria-hidden="true">×</span><span class="sr-only">Retirer ce filtre</span></a>
                        @endforeach
                        @foreach ($catalogSources as $value)
                            @php
                                $withoutSource = $catalogParams;
                                $remaining = array_values(array_diff($catalogSources, [$value]));
                                if ($remaining === []) {
                                    unset($withoutSource['bank_source']);
                                } else {
                                    $withoutSource['bank_source'] = $remaining;
                                }
                            @endphp
                            <a class="adm-filter-chip" href="{{ route('admin.tests', $withoutSource) }}">{{ $sourceOptions[$value] ?? $value }} <span aria-hidden="true">×</span><span class="sr-only">Retirer ce filtre</span></a>
                        @endforeach
                        @if ($hasActiveFilters)
                            <a class="adm-filter-chip-clear" href="{{ $clearCatalogUrl }}">Tout effacer</a>
                        @endif
                        <span class="adm-filter-result-count">{{ number_format($catalog->total(), 0, ',', ' ') }} {{ $catalog->total() > 1 ? 'séries' : 'série' }}</span>
                    </div>

                    <div class="adm-card adm-card-flush adm-series-card">
                        <nav class="adm-saved-views" aria-label="Vues enregistrées">
                            @foreach (['all' => 'Toutes', 'incomplete' => 'Incomplètes', 'drafts' => 'Brouillons', 'never' => 'Jamais passées'] as $viewKey => $viewLabel)
                                @php
                                    $viewQuery = $catalogParams;
                                    if ($viewKey === 'all') {
                                        unset($viewQuery['bank_view']);
                                    } else {
                                        $viewQuery['bank_view'] = $viewKey;
                                    }
                                @endphp
                                <a href="{{ route('admin.tests', $viewQuery) }}" @if ($catalogView === $viewKey) aria-current="page" @endif>
                                    {{ $viewLabel }} <span>{{ number_format($viewCounts[$viewKey] ?? 0, 0, ',', ' ') }}</span>
                                </a>
                            @endforeach
                        </nav>

                        <div class="adm-table-wrap">
                            <table class="adm-table adm-series-table" data-series-table>
                                <thead>
                                    <tr>
                                        <th class="adm-col-check"><input type="checkbox" data-select-all aria-label="Sélectionner toutes les séries de la page"></th>
                                        <th>Série</th>
                                        <th>Questions</th>
                                        <th>Niveaux</th>
                                        <th>Passages</th>
                                        <th>Accès</th>
                                        <th>État</th>
                                        <th class="is-actions"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($catalog as $test)
                                        @php
                                            $ratio = $test->bank_questions_count > 0 ? round($test->questions_count * 100 / $test->bank_questions_count) : 0;
                                            $complete = $test->bank_questions_count > 0 && $test->questions_count >= $test->bank_questions_count;
                                            $shortSkill = ['listening' => 'Orale', 'reading' => 'Écrite', 'grammar' => 'Langue'][$test->skill] ?? $test->skillLabel();
                                        @endphp
                                        <tr>
                                            <td class="adm-col-check"><input type="checkbox" value="{{ $test->id }}" data-series-select aria-label="Sélectionner {{ $test->title }}"></td>
                                            <td>
                                                <a class="adm-series adm-series-compact" href="{{ route('admin.tests.editor', $test) }}">
                                                    <span>
                                                        <strong>{{ $test->title }}</strong>
                                                        <small>{{ $shortSkill }} · {{ $test->duration_minutes }} min · {{ $test->pcloud_quiz_id !== null ? 'pCloud' : 'créée ici' }}</small>
                                                    </span>
                                                </a>
                                            </td>
                                            <td>
                                                <div @class(['adm-series-progress', 'is-incomplete' => ! $complete]) title="{{ $test->questions_count }} disponibles sur {{ $test->bank_questions_count }}">
                                                    <span>{{ $test->questions_count }} sur {{ $test->bank_questions_count }}</span>
                                                    <span class="adm-series-progress-track"><span style="width: {{ $ratio }}%"></span></span>
                                                </div>
                                            </td>
                                            <td><span class="adm-level-tag">{{ $test->level ? str_replace('-', '–', $test->level) : 'A1–C2' }}</span></td>
                                            <td><a class="adm-count-link" href="{{ route('admin.tests', ['test' => $test->id]) }}">{{ $test->attempts_count }}</a></td>
                                            <td>
                                                <details class="adm-menu adm-plan-menu">
                                                    <summary class="adm-access-summary">
                                                        @if (! $test->restricted_to_plans)
                                                            Tous
                                                        @elseif ($test->plans->isNotEmpty())
                                                            {{ $test->plans->count() }} {{ $test->plans->count() > 1 ? 'forfaits' : 'forfait' }}
                                                        @else
                                                            Aucun forfait
                                                        @endif
                                                        <span class="icon icon-chevron-down" aria-hidden="true"></span>
                                                    </summary>
                                                    <form class="adm-menu-panel adm-plan-form" method="POST" action="{{ route('admin.tests.plans.update', $test) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <p class="adm-menu-title">Accès à « {{ \Illuminate\Support\Str::limit($test->title, 40) }} »</p>
                                                        <label class="adm-radio"><input type="radio" name="plan_access" value="all" @checked(! $test->restricted_to_plans)>Tous les forfaits</label>
                                                        <label class="adm-radio"><input type="radio" name="plan_access" value="selected" @checked($test->restricted_to_plans)>Forfaits cochés seulement</label>
                                                        <fieldset>
                                                            <legend>Forfaits autorisés</legend>
                                                            @foreach ($plans as $plan)
                                                                <label class="adm-check"><input type="checkbox" name="plan_ids[]" value="{{ $plan->id }}" @checked($test->plans->contains($plan))>{{ $plan->name }}</label>
                                                            @endforeach
                                                        </fieldset>
                                                        <button class="adm-btn adm-btn-primary adm-btn-sm" type="submit">Enregistrer</button>
                                                    </form>
                                                </details>
                                            </td>
                                            <td>
                                                @if (! $complete)
                                                    <span class="adm-pill pill-danger">À compléter</span>
                                                @elseif ($test->published)
                                                    <span class="adm-pill pill-success">Publié</span>
                                                @else
                                                    <span class="adm-pill pill-neutral">Brouillon</span>
                                                @endif
                                            </td>
                                            <td class="is-actions">
                                                <details class="adm-menu adm-row-menu">
                                                    <summary class="adm-dots-summary" aria-label="Actions pour {{ $test->title }}">···</summary>
                                                    <div class="adm-menu-panel adm-row-menu-panel">
                                                        <a class="adm-menu-link" href="{{ route('admin.tests.editor', $test) }}"><span class="icon icon-images" aria-hidden="true"></span>Questions et images</a>
                                                        @if ($test->published)
                                                            <a class="adm-menu-link" href="{{ route('tests.show', $test->slug) }}" target="_blank" rel="noopener"><span class="icon icon-external-link" aria-hidden="true"></span>Ouvrir le test</a>
                                                        @endif
                                                        <a class="adm-menu-link" href="{{ route('admin.tests', ['test' => $test->id]) }}"><span class="icon icon-activity" aria-hidden="true"></span>Voir les passages</a>
                                                    </div>
                                                </details>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8"><div class="adm-empty"><span class="icon icon-search" aria-hidden="true"></span><p>Aucune série ne correspond.</p></div></td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $catalog->links('admin.partials.pagination') }}
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection
