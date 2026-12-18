@extends('layouts.admin')

@section('content')
    @php
        $imageSrc = $question?->image ? asset($question->imageSource()) : null;
        $audioSrc = $question?->audio ? $question->audioSource() : null;
        $currentAnswer = old('answer', $question?->options->firstWhere('is_correct', true)?->label);
        $previous = $question ? $test->bankQuestions()->where('position', '<', $question->position)->reorder('position', 'desc')->first(['id', 'position']) : null;
        $next = $question ? $test->bankQuestions()->where('position', '>', $question->position)->reorder('position')->first(['id', 'position']) : null;
    @endphp

    <div class="adm-page-head">
        <div>
            <a class="adm-back" href="{{ route('admin.tests.editor', $test) }}"><span class="icon icon-arrow-left" aria-hidden="true"></span>{{ $test->title }}</a>
            <h1>{{ $title }}</h1>
            <div class="adm-meta">
                <span><span class="icon icon-{{ $test->skill === 'listening' ? 'headphones' : 'book-open' }}" aria-hidden="true"></span>{{ $test->skillLabel() }}</span>
                @if ($editable)
                    <span class="adm-pill pill-warning">Brouillon modifiable</span>
                @else
                    <span class="adm-pill pill-neutral"><span class="icon icon-lock-keyhole" aria-hidden="true"></span>Lecture seule</span>
                @endif
            </div>
        </div>
        @if ($question)
            <div class="adm-head-actions adm-stepper">
                @if ($previous)
                    <a class="adm-btn adm-btn-outline" href="{{ route('admin.questions.edit', [$test, $previous->id]) }}"><span class="icon icon-chevron-left" aria-hidden="true"></span>Question {{ $previous->position }}</a>
                @endif
                @if ($next)
                    <a class="adm-btn adm-btn-outline" href="{{ route('admin.questions.edit', [$test, $next->id]) }}">Question {{ $next->position }}<span class="icon icon-chevron-right" aria-hidden="true"></span></a>
                @endif
            </div>
        @endif
    </div>

    @if ($question && ($question->source['missing'] ?? []))
        <div class="adm-banner is-danger">
            <span class="icon icon-circle-alert" aria-hidden="true"></span>
            <div><strong>Médias absents du dossier source</strong><p>{{ implode(', ', $question->source['missing']) }}</p></div>
        </div>
    @endif
    @if (! $editable)
        <div class="adm-banner">
            <span class="icon icon-lock-keyhole" aria-hidden="true"></span>
            <div>
                <strong>Cette version est verrouillée</strong>
                <p>Pour remplacer l’image ou modifier la question, retournez à la série et préparez une révision.</p>
            </div>
        </div>
    @endif

    <form class="adm-editor" method="POST" enctype="multipart/form-data"
          action="{{ $question ? route('admin.questions.update', [$test, $question]) : route('admin.questions.store', $test) }}">
        @csrf
        @if ($question) @method('PATCH') @endif

        <fieldset class="adm-editor-main" @disabled(! $editable)>
            <section class="adm-card">
                <header class="adm-card-head"><div><h2>Énoncé et document</h2><p>Ce que le candidat lit avant de répondre</p></div></header>
                <div class="adm-form">
                    <div class="adm-field adm-field-full">
                        <label for="prompt">Énoncé</label>
                        <textarea id="prompt" name="prompt" rows="3" required data-autosize>{{ old('prompt', $question?->prompt) }}</textarea>
                    </div>
                    <div class="adm-field adm-field-full">
                        <label for="document">Texte du document <span class="adm-optional">facultatif</span></label>
                        <textarea id="document" name="document" rows="4" data-autosize>{{ old('document', $question?->document) }}</textarea>
                    </div>
                    <div class="adm-field adm-field-full">
                        <label for="audio-script">Texte pour la synthèse vocale <span class="adm-optional">facultatif</span></label>
                        <textarea id="audio-script" name="audio_script" rows="3" data-autosize>{{ old('audio_script', $question?->audio_script) }}</textarea>
                    </div>
                </div>
            </section>

            <section class="adm-card">
                <header class="adm-card-head"><div><h2>Choix de réponse</h2><p>Cochez la bonne réponse</p></div></header>
                <div class="adm-options">
                    @foreach (['A', 'B', 'C', 'D'] as $label)
                        <div class="adm-option">
                            <label class="adm-option-radio" title="Bonne réponse">
                                <input type="radio" name="answer" value="{{ $label }}" @checked($currentAnswer === $label)>
                                <span>{{ $label }}</span>
                            </label>
                            <input id="option-{{ $label }}" name="options[{{ $label }}]" value="{{ old('options.'.$label, $question?->options->firstWhere('label', $label)?->text) }}" placeholder="Choix {{ $label }}" aria-label="Choix {{ $label }}">
                        </div>
                    @endforeach
                    <label class="adm-option-none"><input type="radio" name="answer" value="" @checked($currentAnswer === null || $currentAnswer === '')>Réponse à compléter plus tard</label>
                </div>
            </section>

            <section class="adm-card">
                <header class="adm-card-head"><div><h2>Explication</h2><p>Affichée au candidat après correction</p></div></header>
                <div class="adm-field adm-field-full">
                    <label class="sr-only" for="explanation">Explication</label>
                    <textarea id="explanation" name="explanation" rows="3" data-autosize>{{ old('explanation', $question?->explanation) }}</textarea>
                </div>
            </section>
        </fieldset>

        <fieldset class="adm-editor-side" @disabled(! $editable)>
            <section class="adm-card">
                <header class="adm-card-head"><div><h2>Image du document</h2><p>JPG, PNG, WebP ou GIF · 12 Mo max</p></div></header>
                <div class="adm-media" data-media-field>
                    <div class="adm-media-preview {{ $imageSrc ? '' : 'is-empty' }}" data-media-preview>
                        @if ($imageSrc)
                            <a href="{{ $imageSrc }}" target="_blank" rel="noopener" data-lightbox-item data-src="{{ $imageSrc }}" data-caption="Question {{ $question->position }}" aria-label="Agrandir l’image">
                                <img src="{{ $imageSrc }}" alt="Image actuelle de la question {{ $question->position }}" data-media-img>
                                <span class="adm-qzoom"><span class="icon icon-zoom-in" aria-hidden="true"></span></span>
                            </a>
                        @else
                            <img alt="" data-media-img hidden>
                        @endif
                        <span class="adm-media-badge" data-media-badge hidden>Nouvelle image</span>
                    </div>
                    @if ($editable)
                        <label class="adm-dropzone" data-dropzone-input>
                            <input class="sr-only" id="image-upload" name="image_upload" type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-media-input>
                            <span class="icon icon-image-up" aria-hidden="true"></span>
                            <strong>{{ $imageSrc ? 'Remplacer l’image' : 'Ajouter une image' }}</strong>
                            <small>Glissez-déposez ou cliquez pour choisir</small>
                            <span class="adm-dropzone-file" data-media-name></span>
                        </label>
                        @if ($question?->image)
                            <label class="adm-check adm-check-danger"><input type="checkbox" name="remove_image" value="1">Retirer l’image actuelle</label>
                        @endif
                    @endif
                </div>
            </section>

            <section class="adm-card">
                <header class="adm-card-head"><div><h2>Audio</h2><p>MP3, OGG, WAV, M4A, AAC, WebM · 50 Mo max</p></div></header>
                @if ($audioSrc)
                    <audio class="adm-audio" controls preload="none" src="{{ $audioSrc }}" aria-label="Écouter l’audio actuel"></audio>
                @else
                    <p class="adm-muted adm-small">Aucun fichier audio.</p>
                @endif
                @if ($editable)
                    <label class="adm-file">
                        <span class="icon icon-upload" aria-hidden="true"></span>
                        <span data-file-label>{{ $audioSrc ? 'Remplacer l’audio' : 'Choisir un audio' }}</span>
                        <input class="sr-only" id="audio-upload" name="audio_upload" type="file" accept="audio/*" data-file-input>
                    </label>
                    @if ($question?->audio)
                        <label class="adm-check adm-check-danger"><input type="checkbox" name="remove_audio" value="1">Retirer l’audio actuel</label>
                    @endif
                @endif
            </section>

            <section class="adm-card">
                <header class="adm-card-head"><div><h2>Publication</h2></div></header>
                <div class="adm-field">
                    <label for="position">Numéro de la question</label>
                    <input id="position" name="position" type="number" min="1" max="65535" value="{{ old('position', $position) }}" required>
                </div>
                <input type="hidden" name="available" value="0">
                <label class="adm-switch">
                    <input type="checkbox" name="available" value="1" @checked(old('available', $question?->available ?? true))>
                    <span class="adm-switch-track" aria-hidden="true"></span>
                    <span>Inclure dans les tests</span>
                </label>
            </section>

            @if ($editable)
                <div class="adm-save-bar">
                    <button class="adm-btn adm-btn-primary adm-btn-block" type="submit"><span class="icon icon-save" aria-hidden="true"></span>Enregistrer la question</button>
                    <a class="adm-btn adm-btn-ghost adm-btn-block" href="{{ route('admin.tests.editor', $test) }}">Annuler</a>
                </div>
            @endif
        </fieldset>
    </form>

    @if ($question && $editable)
        <form class="adm-danger-zone" method="POST" action="{{ route('admin.questions.destroy', [$test, $question]) }}">
            @csrf
            @method('DELETE')
            <div>
                <strong>Retirer cette question</strong>
                <p>Elle sera supprimée du brouillon uniquement.</p>
            </div>
            <button class="adm-btn adm-btn-danger" type="submit" data-confirm="Retirer la question {{ $question->position }} du brouillon ?"><span class="icon icon-trash-2" aria-hidden="true"></span>Retirer</button>
        </form>
    @endif
@endsection
