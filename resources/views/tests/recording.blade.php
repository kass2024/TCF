<div class="test-recording-panel" data-test-recording>
    <audio class="test-recording" controls preload="none" src="{{ $question->audioSource() }}" aria-label="Audio de la question {{ $question->position }}"></audio>
    <div class="test-player test-player-recorded" data-recording-ui hidden>
        <button type="button" class="test-play" data-recording-toggle aria-label="Écouter l’extrait" aria-pressed="false">
            <span class="test-play-icon" aria-hidden="true"></span>
            <span><strong>Écouter l’extrait</strong><small>Vous pouvez le mettre en pause et le réécouter.</small></span>
        </button>
        <span class="test-recording-time" data-recording-time>0:00 / —</span>
        <div class="test-recording-track">
            @include('tests.waveform')
            <input type="range" min="0" max="0" value="0" step="0.1" aria-label="Position de lecture" data-recording-seek disabled>
        </div>
        <p class="test-recording-error" role="status" data-recording-error hidden></p>
    </div>
</div>
