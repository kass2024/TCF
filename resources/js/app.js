import Alpine from '@alpinejs/csp';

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

window.Alpine = Alpine;
Alpine.start();
