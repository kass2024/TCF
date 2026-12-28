import Alpine from '@alpinejs/csp';
import './test-runner.js';
import './test-recording.js';
import './navigation.js';
import './member-navigation.js';
import './motion.js';
import './admin.js';
import './payment-wait.js';
import './assistant-chat.js';



const photosToReveal = document.querySelectorAll('[data-photo-reveal]');

if (photosToReveal.length && 'IntersectionObserver' in window && window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.remove('photo-reveal-pending');
                observer.unobserve(entry.target);
            }
        }
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.15 });

    for (const photo of photosToReveal) {
        photo.classList.add('photo-reveal-pending');
        observer.observe(photo);
    }
}

const answer = document.querySelector('[data-simulator-answer]');
const count = document.querySelector('[data-simulator-count]');

answer?.addEventListener('input', () => {
    const text = answer.value.trim();
    count.textContent = text === '' ? '0' : String(text.split(/\s+/u).length);
});

const readingTest = document.querySelector('[data-reading-test]');

if (readingTest) {
    const questions = Array.from(readingTest.querySelectorAll('.quiz-question'));
    const score = readingTest.querySelector('[data-quiz-score]');

    readingTest.addEventListener('submit', (event) => {
        event.preventDefault();
        let correct = 0;
        let answered = 0;

        for (const question of questions) {
            const selected = question.querySelector('input:checked');
            const explanation = question.querySelector('.quiz-explanation');

            question.classList.remove('is-correct', 'is-wrong', 'is-unanswered');

            if (!selected) {
                question.classList.add('is-unanswered');
                if (explanation) explanation.hidden = true;
                continue;
            }

            answered += 1;
            const isCorrect = selected.value === question.dataset.answer;
            question.classList.add(isCorrect ? 'is-correct' : 'is-wrong');
            if (isCorrect) correct += 1;
            if (explanation) explanation.hidden = false;
        }

        score.textContent = `Score : ${correct} / ${questions.length}.` + (answered < questions.length ? ' Répondez à toutes les questions pour un score complet.' : '');
    });

    readingTest.addEventListener('reset', () => {
        score.textContent = '';
        for (const question of questions) {
            question.classList.remove('is-correct', 'is-wrong', 'is-unanswered');
            const explanation = question.querySelector('.quiz-explanation');
            if (explanation) explanation.hidden = true;
        }
    });
}

for (const toggle of document.querySelectorAll('[data-password-toggle]')) {
    const input = document.getElementById(toggle.getAttribute('aria-controls'));
    const icon = toggle.querySelector('.icon');

    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
        icon.classList.toggle('icon-eye', !visible);
        icon.classList.toggle('icon-eye-off', visible);
    });
}

for (const avatarInput of document.querySelectorAll('[data-avatar-input]')) {
    const block = avatarInput.closest('[data-avatar-block]');
    const preview = block?.querySelector('[data-avatar-preview]');
    const image = block?.querySelector('[data-avatar-image]');
    const initial = block?.querySelector('[data-avatar-initial]');
    const filename = block?.querySelector('[data-avatar-filename]');
    const remove = block?.querySelector('[data-avatar-remove]');
    if (!preview || !image) continue;

    avatarInput.addEventListener('change', () => {
        const file = avatarInput.files?.[0];
        if (!file) return;

        if (filename) filename.textContent = file.name;
        image.src = URL.createObjectURL(file);
        image.hidden = false;
        if (initial) initial.hidden = true;
        if (remove) remove.checked = false;
    });

    remove?.addEventListener('change', () => {
        if (!remove.checked) return;
        image.hidden = true;
        if (initial) initial.hidden = false;
        if (filename) filename.textContent = 'Aucune photo sélectionnée';
        avatarInput.value = '';
    });
}

for (const copyButton of document.querySelectorAll('[data-copy]')) {
    const label = copyButton.querySelector('[data-copy-label]');
    const status = copyButton.dataset.copyStatus ? document.getElementById(copyButton.dataset.copyStatus) : null;
    const originalLabel = label?.textContent ?? null;
    let resetTimer;

    const markCopied = () => {
        copyButton.classList.add('is-copied');
        if (label) label.textContent = copyButton.dataset.copiedLabel || originalLabel;
        if (status) status.hidden = false;
        clearTimeout(resetTimer);
        resetTimer = setTimeout(() => {
            copyButton.classList.remove('is-copied');
            if (label) label.textContent = originalLabel;
            if (status) status.hidden = true;
        }, 2400);
    };

    copyButton.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(copyButton.dataset.copy);
            markCopied();
        } catch {
            const input = copyButton.closest('.referral-link-row, .pm-share-row, [data-copy-wrap]')?.querySelector('input');
            if (input) {
                input.select();
                if (document.execCommand('copy')) markCopied();
            }
        }
    });
}

const pageviewMeta = document.querySelector('meta[name="visitor-pageview-id"]');
const durationMeta = document.querySelector('meta[name="analytics-duration-url"]');
const csrfMeta = document.querySelector('meta[name="csrf-token"]');

if (pageviewMeta && durationMeta && csrfMeta) {
    const startedAt = Date.now();
    let maxScroll = 0;
    let sent = false;

    const updateScroll = () => {
        const height = document.documentElement.scrollHeight - window.innerHeight;
        const depth = height > 0 ? Math.round((window.scrollY / height) * 100) : 100;
        maxScroll = Math.max(maxScroll, Math.max(0, Math.min(100, depth)));
    };

    const sendDuration = () => {
        if (sent) return;
        const duration = Math.min(86400, Math.max(1, Math.round((Date.now() - startedAt) / 1000)));
        const form = new FormData();
        form.append('_token', csrfMeta.content);
        form.append('pageview_id', pageviewMeta.content);
        form.append('duration', String(duration));
        form.append('scroll', String(maxScroll));
        if (navigator.sendBeacon) {
            sent = navigator.sendBeacon(durationMeta.content, form);
        }
        if (!sent) {
            fetch(durationMeta.content, { method: 'POST', body: form, credentials: 'same-origin', keepalive: true }).catch(() => {});
            sent = true;
        }
    };

    window.addEventListener('scroll', updateScroll, { passive: true });
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') sendDuration();
    });
    window.addEventListener('pagehide', sendDuration);
    updateScroll();
}

window.Alpine = Alpine;
Alpine.start();
