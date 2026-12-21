
const timeLabel = (seconds) => {
    const whole = Math.floor(seconds);
    return `${Math.floor(whole / 60)}:${String(whole % 60).padStart(2, '0')}`;
};

export function initTestRecordings(root = document) {
    for (const panel of root.querySelectorAll('[data-test-recording]')) {
        const audio = panel.querySelector('audio');
        const controls = panel.querySelector('[data-recording-ui]');
        if (!controls.hidden) continue;
        const toggle = panel.querySelector('[data-recording-toggle]');
        const clock = panel.querySelector('[data-recording-time]');
        const seek = panel.querySelector('[data-recording-seek]');
        const error = panel.querySelector('[data-recording-error]');

        const showError = () => {
            error.textContent = 'Impossible de lire cet extrait. Réessayez ou utilisez le lecteur audio.';
            error.hidden = false;
            audio.hidden = false;
        };

        const update = () => {
            const hasDuration = Number.isFinite(audio.duration) && audio.duration > 0;
            const playing = !audio.paused && !audio.ended;
            seek.disabled = !hasDuration;
            seek.max = hasDuration ? String(audio.duration) : '0';
            seek.value = String(audio.currentTime);
            clock.textContent = `${timeLabel(audio.currentTime)} / ${hasDuration ? timeLabel(audio.duration) : '—'}`;
            toggle.setAttribute('aria-pressed', String(playing));
            toggle.setAttribute('aria-label', playing ? 'Mettre l’extrait en pause' : 'Écouter l’extrait');
            toggle.classList.toggle('is-playing', playing);
            controls.style.setProperty('--recording-progress', hasDuration ? `${audio.currentTime / audio.duration * 100}%` : '0%');
        };

        toggle.addEventListener('click', async () => {
            if (!audio.paused) {
                audio.pause();
                return;
            }

            error.hidden = true;
            try {
                await audio.play();
            } catch (failure) {
                if (failure.name !== 'AbortError') showError();
            }
        });

        seek.addEventListener('input', () => { audio.currentTime = Number(seek.value); });

        for (const event of ['durationchange', 'timeupdate', 'play', 'pause', 'ended', 'emptied']) {
            audio.addEventListener(event, update);
        }
        audio.addEventListener('error', showError);
        audio.hidden = true;
        controls.hidden = false;
        update();
    }
}

initTestRecordings();

for (const preview of document.querySelectorAll('[data-prep-example]')) {
    const label = preview.querySelector('[data-preview-label]');
    const speech = window.speechSynthesis;
    if (!speech || !window.SpeechSynthesisUtterance) {
        preview.disabled = true;
        label.textContent = 'Lecture audio indisponible';
        continue;
    }

    let utterance;
    preview.addEventListener('click', () => {
        if (speech.speaking && utterance) {
            const paused = !speech.paused;
            if (paused) speech.pause();
            else speech.resume();
            label.textContent = paused ? 'Reprendre l’écoute' : 'Mettre en pause';
            preview.setAttribute('aria-pressed', String(!paused));
            preview.classList.toggle('is-playing', !paused);
            return;
        }

        utterance = new SpeechSynthesisUtterance(preview.dataset.prepExample);
        utterance.lang = 'fr-CA';
        const reset = () => {
            utterance = null;
            preview.setAttribute('aria-pressed', 'false');
            preview.classList.remove('is-playing');
            label.textContent = 'Réécouter l’extrait';
        };
        utterance.onend = reset;
        utterance.onerror = reset;
        label.textContent = 'Mettre en pause';
        preview.setAttribute('aria-pressed', 'true');
        preview.classList.add('is-playing');
        speech.speak(utterance);
    });
    window.addEventListener('pagehide', () => { if (utterance) speech.cancel(); });
}
