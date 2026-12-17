import Alpine from '@alpinejs/csp';
import './test-runner.js';

Alpine.data('navigation', () => ({
    isOpen: false,

    get navClass() {
        return { 'menu-open': this.isOpen };
    },

    toggle() {
        this.isOpen = !this.isOpen;
    },

    close() {
        this.isOpen = false;
        this.$root.querySelector('.menu-button').focus();
    },
}));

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

window.Alpine = Alpine;
Alpine.start();
