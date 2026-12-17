const test = document.querySelector('[data-listening-test]');

if (test) {
    const card = document.querySelector('[data-test-card]');
    const results = document.querySelector('[data-results]');
    const score = document.querySelector('[data-score]');
    const progress = document.querySelector('[data-progress]');
    const status = test.querySelector('[data-status]');
    const timer = test.querySelector('[data-timer]');
    const timerWrap = timer.closest('.test-timer');
    const navButtons = Array.from(document.querySelectorAll('[data-goto]'));
    const questions = Array.from(test.querySelectorAll('[data-question]'));
    const previous = test.querySelector('[data-prev]');
    const next = test.querySelector('[data-next]');
    const review = document.querySelector('[data-review]');
    const restart = document.querySelector('[data-restart]');
    const total = questions.length;
    const duration = Math.max(1, Number(test.dataset.duration) || 25) * 60;

    let current = 0;
    let remaining = duration;
    let countdown = null;
    let finished = false;

    const formatTime = (seconds) => `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;

    const answeredCount = () => questions.filter((question) => question.querySelector('input:checked')).length;

    const refresh = () => {
        progress.textContent = `${answeredCount()} / ${total} répondues`;

        navButtons.forEach((button, index) => {
            button.classList.toggle('is-answered', Boolean(questions[index].querySelector('input:checked')));
            button.classList.toggle('is-current', index === current);

            if (index === current) {
                button.setAttribute('aria-current', 'true');
            } else {
                button.removeAttribute('aria-current');
            }
        });
    };

    const show = (index) => {
        current = Math.max(0, Math.min(index, total - 1));
        questions.forEach((question, position) => { question.hidden = position !== current; });
        previous.disabled = current === 0;
        next.disabled = current === total - 1;
        refresh();
    };

    const stopClock = () => {
        if (countdown !== null) {
            clearInterval(countdown);
            countdown = null;
        }
    };

    const startClock = () => {
        stopClock();
        countdown = window.setInterval(() => {
            remaining = Math.max(0, remaining - 1);
            timer.textContent = formatTime(remaining);
            timerWrap.classList.toggle('is-low', remaining <= 60);

            if (remaining === 0) finish();
        }, 1000);
    };

    const answerLabel = (key, text) => (text ? `${key} — ${text.replace(/\.+$/u, '')}.` : key);

    const finish = () => {
        if (finished) return;
        finished = true;
        stopClock();
        window.speechSynthesis?.cancel();

        let correct = 0;

        questions.forEach((question, index) => {
            const selected = question.querySelector('input:checked');
            const item = document.querySelector(`[data-review-item="${index}"]`);
            const state = item.querySelector('[data-review-state]');
            const answerLine = item.querySelector('[data-review-answer]');
            const expected = question.dataset.answer;
            const expectedText = question.querySelector(`input[value="${expected}"]`)?.closest('.test-option')?.dataset.optionText ?? '';

            state.classList.remove('is-correct', 'is-wrong', 'is-empty');

            if (!selected) {
                state.textContent = 'Sans réponse';
                state.classList.add('is-empty');
                answerLine.textContent = `Bonne réponse : ${answerLabel(expected, expectedText)}`;
                return;
            }

            const isCorrect = selected.value === expected;
            const chosenText = selected.closest('.test-option')?.dataset.optionText ?? '';

            if (isCorrect) correct += 1;
            state.textContent = isCorrect ? 'Correcte' : 'Incorrecte';
            state.classList.add(isCorrect ? 'is-correct' : 'is-wrong');
            answerLine.textContent = `Votre réponse : ${answerLabel(selected.value, chosenText)}`
                + (isCorrect ? '' : ` Bonne réponse : ${answerLabel(expected, expectedText)}`);
        });

        score.textContent = `${correct} bonne${correct > 1 ? 's' : ''} réponse${correct > 1 ? 's' : ''} sur ${total}`;
        card.hidden = true;
        results.hidden = false;
        results.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const resetPlayer = (button) => {
        const player = button.closest('[data-player]');

        button.disabled = false;
        button.classList.remove('is-playing', 'is-played');
        button.querySelector('.test-play-label').textContent = 'Écouter le document';
        player.classList.remove('is-fallback');
        player.querySelector('[data-player-note]').textContent = 'Une seule écoute';
    };

    navButtons.forEach((button, index) => button.addEventListener('click', () => show(index)));
    previous.addEventListener('click', () => show(current - 1));
    next.addEventListener('click', () => show(current + 1));

    test.addEventListener('change', (event) => {
        if (finished || !event.target.matches('input[type="radio"]')) return;

        const index = Number(event.target.closest('[data-question]').dataset.question);
        status.textContent = `Question ${index + 1} : réponse enregistrée.`;
        refresh();
    });

    review.addEventListener('click', () => {
        if (finished) return;

        const missing = questions.findIndex((question) => !question.querySelector('input:checked'));

        if (missing === -1) {
            status.textContent = 'Toutes les questions ont une réponse. Vous pouvez terminer le test.';
            show(total - 1);
            return;
        }

        status.textContent = `Première question sans réponse : ${missing + 1}.`;
        show(missing);
    });

    test.addEventListener('submit', (event) => {
        event.preventDefault();
        finish();
    });

    restart.addEventListener('click', () => {
        test.reset();
        finished = false;
        remaining = duration;
        timer.textContent = formatTime(remaining);
        timerWrap.classList.remove('is-low');
        status.textContent = '';
        questions.forEach((question) => {
            question.querySelectorAll('[data-play]').forEach(resetPlayer);
        });
        results.hidden = true;
        card.hidden = false;
        startClock();
        show(0);
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    test.addEventListener('click', (event) => {
        const button = event.target.closest('[data-play]');

        if (!button || button.disabled || finished) return;

        const player = button.closest('[data-player]');
        const note = player.querySelector('[data-player-note]');
        const label = button.querySelector('.test-play-label');
        const spokenText = button.dataset.document || '';

        const revealTranscript = () => {
            button.classList.remove('is-playing');
            button.classList.add('is-played');
            button.disabled = true;
            label.textContent = 'Document écouté';
            player.classList.add('is-fallback');
            note.textContent = spokenText;
        };

        button.classList.add('is-playing');

        if (!('speechSynthesis' in window) || spokenText === '') {
            revealTranscript();
            return;
        }

        window.speechSynthesis.cancel();

        const utterance = new SpeechSynthesisUtterance(spokenText);
        utterance.lang = 'fr-FR';
        utterance.rate = 0.92;

        const voice = window.speechSynthesis.getVoices().find((item) => item.lang.startsWith('fr'));
        if (voice) utterance.voice = voice;

        let started = false;

        utterance.onstart = () => { started = true; };
        utterance.onend = () => {
            button.classList.remove('is-playing');
            button.classList.add('is-played');
            label.textContent = 'Document écouté';
        };
        utterance.onerror = revealTranscript;

        window.speechSynthesis.speak(utterance);
        button.disabled = true;

        window.setTimeout(() => {
            if (!started) revealTranscript();
        }, 2000);
    });

    timer.textContent = formatTime(remaining);
    startClock();
    show(0);
}
