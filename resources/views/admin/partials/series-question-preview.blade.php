@php
    $transcription = $test->skill === 'reading' ? $readingPassages->transcription($item) : null;
@endphp
<div class="adm-series-preview-content">
    <h2>Question {{ $item->position }}</h2>
    @if ($item->image && $transcription === null)
        <img src="{{ asset($item->imageSource()) }}" alt="Illustration de la question {{ $item->position }}">
    @endif
    @if ($item->audio)
        @include('tests.recording', ['question' => $item])
    @elseif ($item->audio_script)
        <details><summary>Transcription de l’extrait</summary><p>{{ $item->audio_script }}</p></details>
    @endif
    @if ($test->skill === 'reading' && filled($passage = ($transcription ?? $item->document)))
        @include('tests.reading-passage', ['passage' => $passage])
    @elseif ($item->document)
        <p class="adm-series-document">{{ $item->document }}</p>
    @endif
    <p>{{ $test->skill === 'reading' ? $readingPassages->prompt($item) : $item->prompt }}</p>
    <ul>
        @foreach ($item->options as $option)
            <li @class(['is-correct' => $option->is_correct])>
                <span>{{ filled($option->text) && $option->text !== $option->label ? $option->label.'. '.$option->text : 'Proposition '.$option->label }}</span>
                @if ($option->is_correct)<strong>Bonne réponse</strong>@endif
            </li>
        @endforeach
    </ul>
</div>