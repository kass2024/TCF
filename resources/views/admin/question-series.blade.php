@extends('layouts.admin')

@section('content')
    @php
        $readingPassages = new \App\Support\ReadingPassages();
    @endphp
    @if (! $test)
        {{-- ============ Create a new series ============ --}}
        <div class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('admin.tests', ['view' => 'catalogue']) }}"><span class="icon icon-arrow-left" aria-hidden="true"></span>Banque de tests</a>
                <h1>Nouvelle série</h1>
                <p>Créez un brouillon, puis ajoutez ses questions, images et audios.</p>
            </div>
        </div>
        <section class="adm-card adm-form-card">
            <form class="adm-form" method="POST" action="{{ route('admin.tests.create') }}">
                @csrf
                <div class="adm-field adm-field-full">
                    <label for="title">Titre de la série</label>
                    <input id="title" name="title" value="{{ old('title') }}" maxlength="180" required placeholder="Ex. Compréhension écrite test 45">
                </div>
                <div class="adm-field">
                    <span class="adm-label">Épreuve</span>
                    <div class="adm-choice-cards">
                        <label><input type="radio" name="skill" value="reading" @checked(old('skill', 'reading') === 'reading')><span><span class="icon icon-book-open" aria-hidden="true"></span><strong>Compréhension écrite</strong><small>Documents et images</small></span></label>
                        <label><input type="radio" name="skill" value="listening" @checked(old('skill') === 'listening')><span><span class="icon icon-headphones" aria-hidden="true"></span><strong>Compréhension orale</strong><small>Audios et images</small></span></label>
                    </div>
                </div>
                <div class="adm-field">
                    <label for="duration">Durée (minutes)</label>
                    <input id="duration" type="number" name="duration_minutes" min="1" max="180" value="{{ old('duration_minutes', 60) }}" required>
                    <p class="adm-help">60 min pour l’écrit, 35 min pour l’oral au format officiel.</p>
                </div>
                <div class="adm-form-actions">
                    <a class="adm-btn adm-btn-ghost" href="{{ route('admin.tests', ['view' => 'catalogue']) }}">Annuler</a>
                    <button class="adm-btn adm-btn-primary" type="submit"><span class="icon icon-plus" aria-hidden="true"></span>Créer le brouillon</button>
                </div>
            </form>
        </section>
    @else
        @php
            $withImage = $questions->getCollection()->filter(fn ($q) => $q->image)->count();
            $incomplete = $questions->getCollection()->where('available', false)->count();
        @endphp

        {{-- ============ Series header ============ --}}
        <div class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('admin.tests', ['view' => 'catalogue']) }}"><span class="icon icon-arrow-left" aria-hidden="true"></span>Banque de tests</a>
                <h1>{{ $test->title }}</h1>
                <div class="adm-meta">
                    <span><span class="icon icon-{{ $test->skill === 'listening' ? 'headphones' : 'book-open' }}" aria-hidden="true"></span>{{ $test->skillLabel() }}</span>
                    <span><span class="icon icon-timer" aria-hidden="true"></span>{{ $test->duration_minutes }} min</span>
                    @if ($test->pcloud_quiz_id)<span><span class="icon icon-cloud" aria-hidden="true"></span>pCloud {{ $test->pcloud_quiz_id }}</span>@endif
                    @if ($test->published)
                        <span class="adm-pill pill-success"><span class="adm-dot is-on"></span>En ligne</span>
                    @elseif ($editable)
                        <span class="adm-pill pill-warning">Brouillon modifiable</span>
                    @else
                        <span class="adm-pill pill-neutral">Version archivée</span>
                    @endif
                </div>
            </div>
            <div class="adm-head-actions">
                @if ($test->published)
                    <a class="adm-btn adm-btn-outline" href="{{ route('tests.show', $test->slug) }}" target="_blank" rel="noopener"><span class="icon icon-eye" aria-hidden="true"></span>Aperçu</a>
                @endif
                @if ($editable)
                    <a class="adm-btn adm-btn-outline" href="{{ route('admin.questions.create', $test) }}"><span class="icon icon-plus" aria-hidden="true"></span>Ajouter une question</a>
                    <form method="POST" action="{{ route('admin.tests.publish', $test) }}">
                        @csrf
                        <button class="adm-btn adm-btn-primary" type="submit" data-confirm="Publier cette série ? Elle deviendra visible pour les candidats."><span class="icon icon-send" aria-hidden="true"></span>Publier la série</button>
                    </form>
                @elseif ($test->published)
                    <form method="POST" action="{{ route('admin.tests.revise', $test) }}">
                        @csrf
                        <button class="adm-btn adm-btn-primary" type="submit"><span class="icon icon-git-branch" aria-hidden="true"></span>Préparer une révision</button>
                    </form>
                @endif
            </div>
        </div>

        @if (! $editable)
            <div class="adm-banner">
                <span class="icon icon-lock-keyhole" aria-hidden="true"></span>
                <div>
                    <strong>{{ $test->published ? 'Série en ligne : lecture seule' : 'Version conservée pour l’historique' }}</strong>
                    <p>{{ $test->published ? 'Vous pouvez consulter toutes les images. Pour remplacer une image ou modifier une question, préparez une révision : les tentatives déjà enregistrées restent intactes.' : 'Cette version reste consultable pour l’historique des tentatives.' }}</p>
                </div>
            </div>
        @else
            <div class="adm-banner is-info">
                <span class="icon icon-image-up" aria-hidden="true"></span>
                <div>
                    <strong>Brouillon modifiable</strong>
                    <p>Glissez une image sur une question, ou cliquez sur « Changer l’image », pour la remplacer. Cliquez sur une miniature pour l’agrandir.</p>
                </div>
            </div>
        @endif

        <div class="adm-mini-stats">
            <div><span class="icon icon-list-checks" aria-hidden="true"></span><strong>{{ $questions->total() }}</strong><small>questions</small></div>
            <div><span class="icon icon-image" aria-hidden="true"></span><strong>{{ $withImage }}</strong><small>avec image</small></div>
            <div class="{{ $incomplete ? 'is-alert' : '' }}"><span class="icon icon-circle-alert" aria-hidden="true"></span><strong>{{ $incomplete }}</strong><small>à compléter</small></div>
        </div>

        <div class="adm-series-workspace" data-series-workspace>
        <section class="adm-card adm-card-flush" data-filter-scope>
            <div class="adm-toolbar">
                <label class="adm-search">
                    <span class="icon icon-search" aria-hidden="true"></span>
                    <input type="search" placeholder="Filtrer par numéro, énoncé ou réponse…" aria-label="Filtrer les questions" autocomplete="off" data-filter-input>
                </label>
                <div class="adm-segment" role="group" aria-label="Afficher" data-filter-chips>
                    <label><input type="radio" name="qfilter" value="all" checked><span>Toutes</span></label>
                    <label><input type="radio" name="qfilter" value="image"><span>Avec image</span></label>
                    <label><input type="radio" name="qfilter" value="noimage"><span>Sans image</span></label>
                    <label><input type="radio" name="qfilter" value="incomplete"><span>À compléter</span></label>
                </div>
                <div class="adm-view-toggle" role="group" aria-label="Affichage" data-view-toggle="questions" data-default-view="{{ $editable ? 'grid' : 'list' }}">
                    <button type="button" data-view="grid" aria-pressed="true" title="Galerie"><span class="icon icon-layout-grid" aria-hidden="true"></span></button>
                    <button type="button" data-view="list" aria-pressed="false" title="Liste"><span class="icon icon-list" aria-hidden="true"></span></button>
                </div>
            </div>
            <p class="adm-filter-count" data-filter-count aria-live="polite"></p>

            <div @class(['adm-qgrid', 'is-list' => ! $editable]) data-view-target="questions">
                @forelse ($questions as $question)
                    @php
                        $src = $question->image ? asset($question->imageSource()) : null;
                        $correct = $question->options->firstWhere('is_correct', true);
                        $haystack = mb_strtolower($question->position.' '.$question->prompt.' '.$question->options->pluck('text')->join(' '));
                    @endphp
                    <article class="adm-qcard {{ $question->available ? '' : 'is-incomplete' }}"
                             data-filter-item data-search="{{ $haystack }}"
                             data-has-image="{{ $question->image ? '1' : '0' }}" data-incomplete="{{ $question->available ? '0' : '1' }}"
                             @if ($editable) data-dropzone @endif>
                        <div class="adm-qthumb">
                            @if ($src)
                                <button type="button" class="adm-qthumb-btn" data-lightbox-item data-src="{{ $src }}" data-caption="Question {{ $question->position }} · {{ \Illuminate\Support\Str::limit($question->prompt, 90) }}" aria-label="Agrandir l’image de la question {{ $question->position }}">
                                    <img src="{{ $src }}" alt="" loading="lazy" decoding="async">
                                    <span class="adm-qzoom"><span class="icon icon-zoom-in" aria-hidden="true"></span></span>
                                </button>
                            @else
                                <div class="adm-qthumb-empty"><span class="icon icon-image-off" aria-hidden="true"></span><small>Aucune image</small></div>
                            @endif
                            <span class="adm-qnum">{{ $question->position }}</span>
                            @if ($question->audio || $question->audio_script)<span class="adm-qaudio" title="Audio"><span class="icon icon-headphones" aria-hidden="true"></span></span>@endif
                            @if ($editable)
                                <div class="adm-qdrop" aria-hidden="true"><span class="icon icon-image-up"></span>Déposer pour remplacer</div>
                            @endif
                        </div>
                        <div class="adm-qbody">
                            <button type="button" class="adm-qprompt" data-series-select aria-controls="series-preview" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ \Illuminate\Support\Str::limit($question->prompt, 140) }}</button>
                            <template data-series-template>
                                @include('admin.partials.series-question-preview', ['item' => $question])
                            </template>
                            <div class="adm-qmeta">
                                @if ($question->available)
                                    <span class="adm-pill pill-success">Disponible</span>
                                @else
                                    <span class="adm-pill pill-danger">À compléter</span>
                                @endif
                                <span class="adm-qanswer">{{ $question->options->count() }} choix{{ $correct ? ' · réponse '.$correct->label : '' }}</span>
                            </div>
                        </div>
                        <div class="adm-qactions">
                            <a class="adm-btn adm-btn-sm adm-btn-ghost" href="{{ route('admin.questions.edit', [$test, $question]) }}">
                                <span class="icon icon-{{ $editable ? 'pencil' : 'eye' }}" aria-hidden="true"></span>{{ $editable ? 'Modifier' : 'Consulter' }}
                            </a>
                            @if ($editable)
                                <form method="POST" enctype="multipart/form-data" action="{{ route('admin.questions.image', [$test, $question]) }}" data-quick-upload>
                                    @csrf
                                    <label class="adm-btn adm-btn-sm adm-btn-outline">
                                        <span class="icon icon-image-up" aria-hidden="true"></span>{{ $question->image ? 'Changer l’image' : 'Ajouter une image' }}
                                        <input class="sr-only" type="file" name="image_upload" accept="image/jpeg,image/png,image/webp,image/gif">
                                    </label>
                                    <button class="adm-nojs adm-btn adm-btn-sm" type="submit">Envoyer</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="adm-empty adm-empty-lg">
                        <span class="icon icon-file-question" aria-hidden="true"></span>
                        <p>Aucune question dans cette série.</p>
                        @if ($editable)<a class="adm-btn adm-btn-primary" href="{{ route('admin.questions.create', $test) }}"><span class="icon icon-plus" aria-hidden="true"></span>Ajouter la première question</a>@endif
                    </div>
                @endforelse
            </div>
            <div class="adm-empty adm-filter-empty" data-filter-empty hidden><span class="icon icon-search" aria-hidden="true"></span><p>Aucune question ne correspond au filtre.</p></div>
            {{ $questions->links('admin.partials.pagination') }}
        </section>
        <aside id="series-preview" class="adm-card adm-series-preview" data-series-preview aria-label="Aperçu de la question">
            @if ($questions->isNotEmpty())
                @include('admin.partials.series-question-preview', ['item' => $questions->first()])
            @else
                <p>Aucune question à prévisualiser.</p>
            @endif
        </aside>
        </div>
    @endif
@endsection
