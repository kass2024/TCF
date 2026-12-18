// Home page motion: headline word reveal, scroll reveals with stagger, mock timer.
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- Headline: split words for a staggered blur-in ---------- */
const headline = document.querySelector('.h-hero-copy h1');
if (headline && !reduce) {
    let i = 0;
    const wrap = (node) => {
        for (const child of Array.from(node.childNodes)) {
            if (child.nodeType === Node.TEXT_NODE) {
                const frag = document.createDocumentFragment();
                for (const part of child.textContent.split(/(\s+)/)) {
                    if (!part) continue;
                    if (/^\s+$/.test(part)) { frag.append(part); continue; }
                    const span = document.createElement('span');
                    span.className = 'h-word';
                    span.style.animationDelay = `${0.12 + i++ * 0.07}s`;
                    span.textContent = part;
                    frag.append(span);
                }
                child.replaceWith(frag);
            } else if (child.tagName === 'EM') {
                // keep the gradient phrase (and any punctuation glued to it) as one unit
                const unit = document.createElement('span');
                unit.className = 'h-word';
                unit.style.animationDelay = `${0.12 + i++ * 0.07}s`;
                child.replaceWith(unit);
                unit.append(child);
                const next = unit.nextSibling;
                if (next && next.nodeType === Node.TEXT_NODE) {
                    const m = next.textContent.match(/^[^\s]+/);
                    if (m) { unit.append(m[0]); next.textContent = next.textContent.slice(m[0].length); }
                }
            } else if (child.nodeType === Node.ELEMENT_NODE) {
                wrap(child);
            }
        }
    };
    wrap(headline);
    headline.classList.add('is-split');
}

/* ---------- Scroll reveal with sibling stagger ---------- */
const revealItems = document.querySelectorAll('[data-reveal]');
if (revealItems.length && 'IntersectionObserver' in window && !reduce) {
    document.documentElement.classList.add('js-reveal');

    for (const el of revealItems) {
        const siblings = Array.from(el.parentElement.children).filter((c) => c.hasAttribute('data-reveal'));
        const index = siblings.indexOf(el);
        if (siblings.length > 1) el.style.setProperty('--reveal-delay', `${Math.min(index, 6) * 0.09}s`);
    }

    const io = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                io.unobserve(entry.target);
            }
        }
    }, { rootMargin: '0px 0px -10% 0px', threshold: 0.12 });

    revealItems.forEach((el) => io.observe(el));
}

/* ---------- Mock exam timer ---------- */
const timer = document.querySelector('[data-mock-timer]');
if (timer && !reduce) {
    let seconds = 42 * 60 + 18;
    setInterval(() => {
        seconds = seconds > 0 ? seconds - 1 : 60 * 60;
        const m = String(Math.floor(seconds / 60)).padStart(2, '0');
        const s = String(seconds % 60).padStart(2, '0');
        timer.textContent = `${m}:${s}`;
    }, 1000);
}
