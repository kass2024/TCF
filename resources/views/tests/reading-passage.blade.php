@php
    $paragraphs = preg_split('/(?:\R[^\S\r\n]*){2,}/u', trim($passage), flags: PREG_SPLIT_NO_EMPTY);
@endphp
<div class="reading-passage" role="group" aria-label="Document à lire">
    @foreach ($paragraphs ?: [] as $paragraph)
        <p @class(['reading-passage-lead' => $loop->first && $loop->count > 1 && mb_strlen($paragraph) <= 180])>{{ $paragraph }}</p>
    @endforeach
</div>
