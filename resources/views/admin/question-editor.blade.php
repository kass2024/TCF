@extends('layouts.admin')

@section('content')
    <div class="admin-page-heading">
        <div><h1>{{ $title }}</h1><p>{{ $test->title }}</p></div>
        <a class="text-link" href="{{ route('admin.tests.editor', $test) }}">Retour aux questions</a>
    </div>
    <section class="admin-panel">
        @if ($question)
            @if ($question->source['missing'] ?? [])
                <p class="form-alert">Médias absents du dossier source · {{ implode(', ', $question->source['missing']) }}</p>
            @endif
            @if ($question->image)
                <img class="test-image" src="{{ asset($question->imageSource()) }}" alt="Document de la question {{ $question->position }}" loading="lazy">
            @endif
            @if ($question->audio)
                <audio class="test-recording" controls preload="none" src="{{ $question->audioSource() }}" aria-label="Écouter le document"></audio>
            @endif
        @endif

        <form class="admin-settings-form" method="POST" enctype="multipart/form-data" action="{{ $question ? route('admin.questions.update', [$test, $question]) : route('admin.questions.store', $test) }}">
            @csrf
            @if ($question) @method('PATCH') @endif
            <fieldset class="bank-question-fields" @disabled(! $editable)>
                <div class="field"><label for="position">Numéro</label><input id="position" name="position" type="number" min="1" max="65535" value="{{ old('position', $position) }}" required></div>
                <div class="field"><label for="prompt">Énoncé</label><textarea id="prompt" name="prompt" rows="3" required>{{ old('prompt', $question?->prompt) }}</textarea></div>
                <div class="field"><label for="document">Texte du document</label><textarea id="document" name="document" rows="4">{{ old('document', $question?->document) }}</textarea></div>
                <div class="field"><label for="audio-script">Texte pour la synthèse vocale</label><textarea id="audio-script" name="audio_script" rows="3">{{ old('audio_script', $question?->audio_script) }}</textarea></div>
                <div class="field"><label for="image-upload">Image (JPG, PNG, WebP, GIF)</label><input id="image-upload" name="image_upload" type="file" accept="image/jpeg,image/png,image/webp,image/gif"></div>
                @if ($question?->image)<label class="checkbox-field"><input type="checkbox" name="remove_image" value="1">Retirer l’image</label>@endif
                <div class="field"><label for="audio-upload">Audio (MP3, OGG, WAV, M4A, AAC, WebM)</label><input id="audio-upload" name="audio_upload" type="file" accept="audio/*"></div>
                @if ($question?->audio)<label class="checkbox-field"><input type="checkbox" name="remove_audio" value="1">Retirer l’audio</label>@endif
                @foreach (['A', 'B', 'C', 'D'] as $label)
                    <div class="field">
                        <label for="option-{{ $label }}">Choix {{ $label }}</label>
                        <input id="option-{{ $label }}" name="options[{{ $label }}]" value="{{ old('options.'.$label, $question?->options->firstWhere('label', $label)?->text) }}">
                    </div>
                @endforeach
                <div class="field"><label for="answer">Bonne réponse</label><select id="answer" name="answer">
                    <option value="">À compléter</option>
                    @foreach (['A', 'B', 'C', 'D'] as $label)
                        <option value="{{ $label }}" @selected(old('answer', $question?->options->firstWhere('is_correct', true)?->label) === $label)>{{ $label }}</option>
                    @endforeach
                </select></div>
                <div class="field"><label for="explanation">Explication</label><textarea id="explanation" name="explanation" rows="3">{{ old('explanation', $question?->explanation) }}</textarea></div>
                <input type="hidden" name="available" value="0">
                <label class="checkbox-field"><input type="checkbox" name="available" value="1" @checked(old('available', $question?->available ?? true))>Inclure dans les tests</label>
            </fieldset>
            @if ($editable)<button class="button" type="submit">Enregistrer la question</button>@endif
        </form>
        @if ($question && $editable)
            <form class="section-action" method="POST" action="{{ route('admin.questions.destroy', [$test, $question]) }}">
                @csrf
                @method('DELETE')
                <button class="button button-outline" type="submit">Retirer la question du brouillon</button>
            </form>
        @endif
    </section>
@endsection
