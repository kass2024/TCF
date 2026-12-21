@extends('layouts.admin')

@section('content')
    @php($view = request('view') === 'catalogue' ? 'catalogue' : 'attempts')

    <div class="adm-page-head">
        <div>
            <h1>{{ $view === 'catalogue' ? 'Banque de tests' : 'Tentatives' }}</h1>
            <p>{{ $view === 'catalogue' ? 'Gérez les séries, leurs questions, leurs images et l’accès par forfait.' : 'Consultez les tentatives et retrouvez le forfait qui a autorisé chaque passage.' }}</p>
        </div>
        @if ($view === 'catalogue')
            <a class="adm-btn adm-btn-primary" href="{{ route('admin.tests.new') }}"><span class="icon icon-plus" aria-hidden="true"></span>Nouvelle série</a>
        @endif
    </div>

    <nav class="adm-tabs" aria-label="Vue">
        <a href="{{ route('admin.tests', ['view' => 'catalogue']) }}" @if ($view === 'catalogue') aria-current="page" @endif>
            <span class="icon icon-library" aria-hidden="true"></span>Banque de tests <span class="adm-tab-count">{{ $catalog->total() }}</span>
        </a>
        <a href="{{ route('admin.tests') }}" @if ($view === 'attempts') aria-current="page" @endif>
            <span class="icon icon-activity" aria-hidden="true"></span>Tentatives <span class="adm-tab-count">{{ $attempts->total() }}</span>
        </a>
    </nav>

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
        <div class="adm-mini-stats">
            <div><span class="icon icon-cloud" aria-hidden="true"></span><strong>{{ $pcloudCount }}</strong><small>séries importées de pCloud</small></div>
            <div><span class="icon icon-info" aria-hidden="true"></span><small>Tout paiement confirmé ouvre les séries publiées. L’accès par forfait concerne les inscriptions sans paiement.</small></div>
        </div>

        <section class="adm-catalogue-layout" id="catalogue">
            <form method="GET" action="{{ route('admin.tests') }}" class="adm-card adm-toolbar adm-catalogue-filters" data-live-search="catalogue-results">
                <div class="adm-catalogue-filter-head"><h2>Filtres</h2><a class="adm-link" href="{{ route('admin.tests', ['view' => 'catalogue']) }}">Effacer</a></div>
                <input type="hidden" name="view" value="catalogue">
                <label class="adm-search">
                    <span class="icon icon-search" aria-hidden="true"></span>
                    <input name="bank_q" type="search" value="{{ $catalogSearch }}" placeholder="Titre ou ID pCloud…" aria-label="Chercher une série" autocomplete="off">
                    <span class="adm-spinner" aria-hidden="true"></span>
                </label>
                <div class="adm-segment" role="group" aria-label="Épreuve">
                    @foreach (['' => 'Toutes les épreuves', 'reading' => 'Compréhension écrite', 'listening' => 'Compréhension orale'] as $value => $label)
                        <label><input type="radio" name="bank_skill" value="{{ $value }}" @checked($catalogSkill === $value)><span>{{ $label }}</span></label>
                    @endforeach
                </div>
                <div class="adm-select">
                    <select name="bank_source" aria-label="Source">
                        <option value="">Toutes les sources</option>
                        <option value="pcloud" @selected($catalogSource === 'pcloud')>pCloud</option>
                        <option value="local" @selected($catalogSource === 'local')>Séries locales</option>
                    </select>
                </div>
                <button class="adm-btn adm-btn-primary adm-nojs" type="submit">Chercher</button>
            </form>

            <div id="catalogue-results" class="adm-card adm-card-flush" data-live-results aria-live="polite">
                <div class="adm-table-wrap">
                    <table class="adm-table">
                        <thead><tr><th>Série</th><th>Source</th><th>Questions</th><th class="is-num">Tentatives</th><th>Statut</th><th>Accès</th><th class="is-actions"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            @forelse ($catalog as $test)
                                @php($ratio = $test->bank_questions_count > 0 ? round($test->questions_count * 100 / $test->bank_questions_count) : 0)
                                <tr>
                                    <td>
                                        <a class="adm-series" href="{{ route('admin.tests.editor', $test) }}">
                                            <span class="adm-series-icon {{ $test->skill === 'listening' ? 'is-listening' : '' }}"><span class="icon icon-{{ $test->skill === 'listening' ? 'headphones' : 'book-open' }}" aria-hidden="true"></span></span>
                                            <span><strong>{{ $test->title }}</strong><small>{{ $test->skillLabel() }} · {{ $test->duration_minutes }} min</small></span>
                                        </a>
                                    </td>
                                    <td>
                                        @if ($test->pcloud_quiz_id !== null)
                                            <span class="adm-pill pill-info"><span class="icon icon-cloud" aria-hidden="true"></span>pCloud</span>
                                            <small class="adm-sub">ID {{ $test->pcloud_quiz_id }}</small>
                                        @else
                                            <span class="adm-pill pill-neutral">Locale</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="adm-progress {{ $ratio === 100 ? 'is-full' : '' }}" title="{{ $test->questions_count }} disponibles sur {{ $test->bank_questions_count }}">
                                            <span class="adm-progress-track"><span style="width: {{ $ratio }}%"></span></span>
                                            <small>{{ $test->questions_count }} / {{ $test->bank_questions_count }}</small>
                                        </div>
                                    </td>
                                    <td class="is-num"><a class="adm-count-link" href="{{ route('admin.tests', ['test' => $test->id]) }}">{{ $test->attempts_count }}</a></td>
                                    <td>
                                        @if ($test->published)
                                            <span class="adm-pill pill-success"><span class="adm-dot is-on"></span>Publié</span>
                                        @else
                                            <span class="adm-pill pill-warning">Brouillon</span>
                                        @endif
                                    </td>
                                    <td>
                                        <details class="adm-menu adm-plan-menu">
                                            <summary class="adm-plan-summary">
                                                <span class="icon icon-key-round" aria-hidden="true"></span>
                                                @if (! $test->restricted_to_plans)
                                                    Tous les forfaits
                                                @elseif ($test->plans->isNotEmpty())
                                                    {{ \Illuminate\Support\Str::limit($test->plans->pluck('name')->join(', '), 28) }}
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
                                    <td class="is-actions">
                                        <div class="adm-row-actions">
                                            <a class="adm-icon-btn" href="{{ route('admin.tests.editor', $test) }}" title="Questions et images" aria-label="Questions de {{ $test->title }}"><span class="icon icon-images" aria-hidden="true"></span></a>
                                            @if ($test->published)
                                                <a class="adm-icon-btn" href="{{ route('tests.show', $test->slug) }}" target="_blank" rel="noopener" title="Ouvrir le test" aria-label="Ouvrir {{ $test->title }}"><span class="icon icon-external-link" aria-hidden="true"></span></a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7"><div class="adm-empty"><span class="icon icon-search" aria-hidden="true"></span><p>Aucune série ne correspond.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $catalog->links('admin.partials.pagination') }}
            </div>
        </section>
    @endif
@endsection
