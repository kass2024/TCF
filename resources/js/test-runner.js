const runner = document.querySelector('[data-test-runner]');

if (runner) {
    const startUrl = runner.dataset.startUrl;
    const answersTemplate = runner.dataset.answersUrl;
    const submitTemplate = runner.dataset.submitUrl;
    const dashboardUrl = runner.dataset.dashboardUrl;
    const loginUrl = runner.dataset.loginUrl || '/connexion';
    const duration = Math.max(1, Number(runner.dataset.duration) || 20) * 60;
    const isPublic = runner.hasAttribute('data-public');
    let scoring = {};
    try { scoring = JSON.parse(runner.dataset.scoring || '{}'); } catch (error) { scoring = {}; }

    const card = runner.querySelector('[data-runner-card]');
    const toolbar = runner.querySelector('[data-toolbar]');
    const form = runner.querySelector('[data-runner-form]');
    const loading = runner.querySelector('[data-loading]');
    const results = runner.querySelector('[data-results]');
    const scoreEl = runner.querySelector('[data-score]');
    const badgesEl = runner.querySelector('[data-result-badges]');
    const breakdownEl = runner.querySelector('[data-result-breakdown]');
    const extraEl = runner.querySelector('[data-result-extra]');
    const reviewList = runner.querySelector('[data-review-list]');
    const statusEl = runner.querySelector('[data-status]');
    const timerEl = runner.querySelector('[data-timer]');
    const timerWrap = timerEl.closest('.test-timer');
    const questions = Array.from(form.querySelectorAll('[data-question]'));

    const preloadAudio = (index, mode = 'auto') => {
        const audio = questions[index]?.querySelector('audio');
        if (!audio) return;

        if (audio.preload !== mode) audio.preload = mode;
        if (audio.readyState === 0) audio.load();
    };
    const navButtons = Array.from(runner.querySelectorAll('[data-goto]'));
    const previous = form.querySelector('[data-prev]');
    const next = form.querySelector('[data-next]');
    const review = runner.querySelector('[data-review]');
    const restart = runner.querySelector('[data-restart]');
    const intro = runner.querySelector('[data-test-intro]');
    const heading = runner.querySelector('[data-test-heading]');
    const startButton = runner.querySelector('[data-test-start]');
    const flag = runner.querySelector('[data-test-flag]');
    const finishDialog = runner.querySelector('[data-finish-dialog]');
    const marked = new Set();
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    let attempt = null;
    let localStartedAt = null;
    let current = 0;
    let countdown = null;
    let finished = false;
    let saving = Promise.resolve();
    let stopPlayback = null;

    const api = async (url, options = {}) => {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                ...(options.headers ?? {}),
            },
        });

        if (response.status === 401) {
            window.location.assign('/connexion');
            throw new Error('Votre session a expiré.');
        }

        if (response.status === 403) {
            window.location.assign(dashboardUrl);
            throw new Error('Un forfait actif est nécessaire.');
        }

        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(payload.message ?? 'Une erreur est survenue.');
        }

        return payload;
    };

    const formatTime = (seconds) => `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;

    const answeredCount = () => questions.filter((question) => question.querySelector('input:checked')).length;

    const refresh = () => {
        const progress = runner.querySelector('[data-progress]');
        const count = answeredCount();
        heading?.style.setProperty('--test-progress', questions.length ? (count / questions.length * 100) + '%' : '0%');
        if (progress) {
            progress.textContent = `${count} réponse${count > 1 ? 's' : ''} sur ${questions.length}`;
        }

        const position = runner.querySelector('[data-test-position]');
        if (position) position.textContent = `Question ${questions[current]?.dataset.position ?? current + 1} sur ${questions.length}`;
        flag?.setAttribute('aria-pressed', String(marked.has(current)));

        navButtons.forEach((button, index) => {
            button.classList.toggle('is-review', marked.has(index));
            button.classList.toggle('is-answered', Boolean(questions[index].querySelector('input:checked')));
            button.classList.toggle('is-current', index === current);
            button.setAttribute('aria-current', index === current ? 'true' : 'false');
        });
    };

    const show = (index) => {
        const target = Math.max(0, Math.min(index, questions.length - 1));
        if (target !== current) {
            stopPlayback?.();
            questions[current]?.querySelector('audio')?.pause();
        }
        current = target;
        questions.forEach((question, position) => { question.hidden = position !== current; });
        previous.disabled = current === 0;
        next.disabled = current === questions.length - 1;
        preloadAudio(current, 'auto');
        preloadAudio(current + 1, 'auto');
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
        const startedAt = attempt?.started_at ? new Date(attempt.started_at).getTime() : localStartedAt;
        if (!startedAt) return;

        const deadline = startedAt + duration * 1000;

        const update = () => {
            const remaining = Math.max(0, Math.round((deadline - Date.now()) / 1000));
            timerEl.textContent = formatTime(remaining);
            timerWrap.classList.toggle('is-low', remaining <= 60);

            if (remaining === 0 && !finished) {
                finish();
            }
        };

        update();
        countdown = window.setInterval(update, 1000);
    };

    const restore = (payload) => {
        payload.questions.forEach((question) => {
            if (question.selected_option_id === null) return;

            const fieldset = questions.find((item) => Number(item.dataset.questionId) === question.id);
            const input = fieldset?.querySelector(`input[value="${question.selected_option_id}"]`);
            if (input) input.checked = true;
        });
    };

    const saveAnswer = (questionId, optionId) => {
        if (isPublic) {
            statusEl.textContent = 'Réponse enregistrée.';
            return;
        }
        if (!attempt) return;

        saving = saving
            .then(() => api(answersTemplate.replace('__ATTEMPT__', attempt.id), {
                method: 'PATCH',
                body: JSON.stringify({
                    question_id: Number(questionId),
                    option_id: Number(optionId),
                }),
            }))
            .then(() => {
                statusEl.textContent = 'Réponse enregistrée.';
            })
            .catch((error) => {
                statusEl.textContent = error.message;
            });
    };

    const resetPlayer = (button) => {
        const player = button.closest('[data-player]');
        if (!player) return;

        button.disabled = false;
        button.classList.remove('is-playing');
        button.querySelector('.test-play-label').textContent = 'Écouter le document';
        player.classList.remove('is-fallback');
        player.querySelector('[data-player-note]').textContent = 'Réécoute possible';
    };

    const describeAnswer = (label, text) => (text && text !== label ? `${label} — ${text}` : (label || ''));

    const weightForPosition = (position) => {
        const bands = Array.isArray(scoring.weights) ? scoring.weights : [];
        const band = bands.find((item) => position >= Number(item.from) && position <= Number(item.to));
        return band ? Number(band.points) : 0;
    };

    const bandLabel = (type, value) => {
        const bands = scoring.cefr?.[type] ?? [];
        const band = bands.find((item) => value >= Number(item.min) && value <= Number(item.max));
        return band ? band.label : '';
    };

    const nclcFor = (section, value) => {
        const key = String(section || 'CO').toLowerCase();
        const bands = scoring.nclc?.[key] ?? [];
        const band = bands.find((item) => value >= Number(item.min) && value <= Number(item.max));
        return band ? String(band.nclc) : (scoring.below_min || '< NCLC 4');
    };

    const bandBreakdown = (items) => {
        const bands = Array.isArray(scoring.weights) ? scoring.weights : [];
        return bands.map((band) => {
            const from = Number(band.from);
            const to = Number(band.to);
            const bandItems = items.filter((item) => item.position >= from && item.position <= to);
            if (!bandItems.length) return null;
            const correct = bandItems.filter((item) => item.is_correct).length;
            return {
                level: band.level,
                correct,
                total: bandItems.length,
                points: correct * Number(band.points),
                max_points: bandItems.length * Number(band.points),
            };
        }).filter(Boolean);
    };

    const collectTrialResults = () => {
        const items = questions.map((fieldset) => {
            const prompt = fieldset.querySelector('.test-prompt')?.textContent ?? '';
            const inputs = Array.from(fieldset.querySelectorAll('input[type="radio"]'));
            const options = inputs.map((input) => {
                const label = input.closest('label');
                return {
                    id: Number(input.value),
                    label: label?.querySelector('.test-option-key')?.textContent?.trim() ?? '',
                    text: label?.querySelector('.test-option-text')?.textContent?.trim() ?? '',
                };
            });
            const selectedInput = inputs.find((input) => input.checked) ?? null;
            const selectedId = selectedInput ? Number(selectedInput.value) : null;
            const correctId = Number(fieldset.dataset.correctId);
            const correct = options.find((option) => option.id === correctId);

            return {
                id: Number(fieldset.dataset.questionId),
                position: Number(fieldset.dataset.position),
                prompt,
                options,
                selected_option_id: selectedId,
                is_correct: selectedId !== null && selectedId === correctId,
                correct_option_id: correctId,
                correct_label: correct?.label ?? '',
                correct_text: correct?.text ?? '',
                explanation: fieldset.dataset.explanation ?? '',
            };
        });

        const correctCount = items.filter((item) => item.is_correct).length;
        const score = items.reduce((sum, item) => sum + (item.is_correct ? weightForPosition(item.position) : 0), 0);
        const total = items.reduce((sum, item) => sum + weightForPosition(item.position), 0);
        const section = scoring.section || 'CO';
        const cefr = bandLabel('qcm', score);
        const nclc = nclcFor(section, score);

        return {
            score,
            total,
            correct_count: correctCount,
            cefr,
            nclc,
            section,
            target_nclc: Number(scoring.target_nclc || 7),
            target_nclc_met: Number(nclc) >= Number(scoring.target_nclc || 7),
            score_percent: total ? Math.round((score / total) * 100) : 0,
            bands: bandBreakdown(items),
            is_public: true,
            questions: items,
        };
    };

    const renderSummary = (payload) => {
        const correct = payload.score ?? 0;
        const total = payload.total ?? 0;
        scoreEl.textContent = `${correct} / ${total}`
            + (payload.score_percent !== null && payload.score_percent !== undefined ? ` (${payload.score_percent} %)` : '');

        if (badgesEl) {
            badgesEl.innerHTML = '';
            if (payload.cefr) {
                const badge = document.createElement('span');
                badge.className = 'test-badge';
                badge.textContent = `CECR : ${payload.cefr}`;
                badgesEl.append(badge);
            }
            if (payload.nclc) {
                const badge = document.createElement('span');
                badge.className = 'test-badge';
                badge.textContent = `NCLC : ${payload.nclc}`;
                badgesEl.append(badge);
            }
            if (payload.nclc) {
                const target = document.createElement('span');
                target.className = 'test-badge ' + (payload.target_nclc_met ? 'is-success' : 'is-warning');
                target.textContent = `Objectif NCLC ${payload.target_nclc ?? 7} : ${payload.target_nclc_met ? '✅' : '❌'}`;
                badgesEl.append(target);
            }
        }

        if (breakdownEl) {
            breakdownEl.innerHTML = '';
            (payload.bands ?? []).forEach((band) => {
                const row = document.createElement('div');
                row.className = 'test-band';
                const label = document.createElement('span');
                label.textContent = `${band.level} ${band.correct}/${band.total}`;
                const bar = document.createElement('span');
                bar.className = 'test-band-bar';
                const fill = document.createElement('span');
                fill.style.width = `${band.total ? Math.round((band.correct / band.total) * 100) : 0}%`;
                bar.append(fill);
                const points = document.createElement('span');
                points.textContent = `${band.points}/${band.max_points} pts`;
                row.append(label, bar, points);
                breakdownEl.append(row);
            });
        }

        if (extraEl) {
            extraEl.innerHTML = '';
            if (payload.is_public) {
                const note = document.createElement('p');
                note.className = 'test-save-hint';
                note.textContent = 'Connectez-vous pour sauvegarder vos résultats et générer votre attestation d’entraînement.';
                const link = document.createElement('a');
                link.className = 'test-finish';
                link.href = loginUrl;
                link.textContent = 'Connectez-vous pour sauvegarder';
                extraEl.append(note, link);
            }
        }
    };

    const showResults = (payload) => {
        if (!isPublic && payload.result_url) {
            window.location.assign(payload.result_url);
            return;
        }

        finished = true;
        stopClock();
        card.hidden = true;
        if (heading) heading.hidden = true;
        if (finishDialog?.open) finishDialog.close();
        results.hidden = false;

        renderSummary(payload);

        reviewList.innerHTML = '';

        payload.questions.forEach((question) => {
            const item = document.createElement('li');
            const selected = question.options.find((option) => option.id === question.selected_option_id);
            const isCorrect = question.is_correct === true;

            const title = document.createElement('p');
            title.className = 'test-review-title';
            const label = document.createElement('span');
            label.textContent = `Question ${question.position}`;
            const state = document.createElement('span');
            state.className = 'test-review-state ' + (selected ? (isCorrect ? 'is-correct' : 'is-wrong') : 'is-empty');
            state.textContent = selected ? (isCorrect ? 'Correcte' : 'Incorrecte') : 'Sans réponse';
            title.append(label, state);

            const prompt = document.createElement('p');
            prompt.className = 'test-review-prompt';
            prompt.textContent = question.prompt;

            const answerLine = document.createElement('p');
            answerLine.className = 'test-review-answer';
            answerLine.textContent = `Votre réponse : ${selected ? describeAnswer(selected.label, selected.text) : 'aucune'}`
                + (isCorrect ? '' : ` · Bonne réponse : ${describeAnswer(question.correct_label, question.correct_text)}`);

            const explanation = document.createElement('p');
            explanation.className = 'test-review-explanation';
            explanation.textContent = question.explanation ?? '';

            item.append(title, prompt, answerLine, explanation);
            reviewList.append(item);
        });

        results.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const finish = async () => {
        if (finished || (!attempt && !isPublic)) return;

        finished = true;
        stopClock();
        stopPlayback?.();
        questions[current]?.querySelector('audio')?.pause();

        if (isPublic) {
            showResults(collectTrialResults());
            return;
        }

        statusEl.textContent = 'Correction en cours…';

        try {
            await saving;
            const payload = await api(submitTemplate.replace('__ATTEMPT__', attempt.id), { method: 'POST' });
            attempt = payload.data;
            showResults(payload.data);
        } catch (error) {
            finished = false;
            statusEl.textContent = error.message;
        }
    };

    const start = async () => {
        if (isPublic) {
            loading.hidden = true;
            toolbar.hidden = false;
            form.hidden = false;
            show(0);
            localStartedAt = Date.now();
            startClock();
            statusEl.textContent = 'Entraînement gratuit : vos réponses restent dans votre navigateur.';
            return;
        }

        loading.hidden = false;
        loading.textContent = 'Chargement de votre test…';

        try {
            const payload = await api(startUrl, { method: 'POST' });
            attempt = payload.data;

            if (attempt.status === 'submitted') {
                loading.hidden = true;
                toolbar.hidden = true;
                form.hidden = true;
                showResults(attempt);
                return;
            }

            loading.hidden = true;
            toolbar.hidden = false;
            form.hidden = false;
            restore(attempt);
            show(0);
            startClock();
            statusEl.textContent = 'Vos réponses sont enregistrées automatiquement.';
        } catch (error) {
            loading.hidden = false;
            loading.textContent = error.message;
        }
    };

    navButtons.forEach((button, index) => button.addEventListener('click', () => show(index)));
    previous.addEventListener('click', () => show(current - 1));
    next.addEventListener('click', () => show(current + 1));

    form.addEventListener('change', (event) => {
        const input = event.target.closest('input[type="radio"]');
        if (!input || finished) return;

        const fieldset = input.closest('[data-question]');
        saveAnswer(fieldset.dataset.questionId, input.value);
        refresh();
    });

    review.addEventListener('click', () => {
        if (finished) return;

        const missing = questions.findIndex((question) => !question.querySelector('input:checked'));

        if (missing === -1) {
            statusEl.textContent = 'Toutes les questions ont une réponse. Vous pouvez terminer le test.';
            show(questions.length - 1);
            return;
        }

        statusEl.textContent = `Première question sans réponse : ${questions[missing].dataset.position}.`;
        show(missing);
    });

    flag?.addEventListener('click', () => {
        if (marked.has(current)) marked.delete(current);
        else marked.add(current);
        refresh();
    });

    runner.querySelector('[data-test-confirm]')?.addEventListener('click', () => {
        runner.querySelector('[data-finish-summary]').textContent =
            `${answeredCount()} réponses sur ${questions.length}. Les questions sans réponse sont comptées comme incorrectes.`;
        finishDialog.showModal();
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (finishDialog?.open) finishDialog.close();
        finish();
    });

    restart.addEventListener('click', async () => {
        results.hidden = true;
        card.hidden = false;
        if (heading) heading.hidden = false;
        marked.clear();
        form.reset();
        form.querySelectorAll('audio').forEach((audio) => { audio.currentTime = 0; });
        form.querySelectorAll('[data-play]').forEach(resetPlayer);
        finished = false;
        attempt = null;
        localStartedAt = null;
        statusEl.textContent = '';
        await start();
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    form.addEventListener('click', (event) => {
        const button = event.target.closest('[data-play]');
        if (!button || button.disabled || finished) return;

        if (button.classList.contains('is-playing')) {
            stopPlayback?.();
            return;
        }

        stopPlayback?.();
        const player = button.closest('[data-player]');
        const note = player.querySelector('[data-player-note]');
        const label = button.querySelector('.test-play-label');
        const spokenText = button.dataset.document;
        const synthesis = window.speechSynthesis;

        const revealTranscript = () => {
            player.classList.add('is-fallback');
            note.textContent = spokenText;
        };

        if (!synthesis || !window.SpeechSynthesisUtterance) {
            button.disabled = true;
            label.textContent = 'Audio indisponible';
            revealTranscript();
            return;
        }

        const utterance = new window.SpeechSynthesisUtterance(spokenText);
        utterance.lang = 'fr-CA';
        utterance.rate = 0.95;

        const clearPlayback = (nextLabel) => {
            stopPlayback = null;
            button.classList.remove('is-playing');
            label.textContent = nextLabel;
        };

        const stop = () => {
            clearPlayback('Réécouter le document');
            synthesis.cancel();
        };

        const complete = (nextLabel) => {
            if (stopPlayback !== stop) return;

            clearPlayback(nextLabel);
            revealTranscript();
        };

        utterance.onend = () => complete('Réécouter le document');
        utterance.onerror = () => complete('Réessayer l’audio');
        stopPlayback = stop;
        button.classList.add('is-playing');
        label.textContent = 'Arrêter l’écoute';
        synthesis.speak(utterance);
    });

    const soundButton = runner.querySelector('[data-test-sound]');
    if (soundButton) {
        soundButton.addEventListener('click', () => {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            const context = new AudioContext();
            const oscillator = context.createOscillator();
            const gain = context.createGain();
            oscillator.type = 'sine';
            oscillator.frequency.value = 660;
            gain.gain.setValueAtTime(0.08, context.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, context.currentTime + 0.35);
            oscillator.connect(gain);
            gain.connect(context.destination);
            oscillator.start();
            oscillator.stop(context.currentTime + 0.35);
            const label = soundButton.textContent;
            soundButton.textContent = 'Son OK';
            window.setTimeout(() => { soundButton.textContent = label; context.close(); }, 900);
        });
    }

    if (startButton) {
        startButton.addEventListener('click', () => {
            intro.hidden = true;
            heading.hidden = false;
            card.hidden = false;
            start();
        }, { once: true });
    } else {
        start();
    }
}
