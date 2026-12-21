// Header behaviour: desktop dropdowns, mobile drawer, scrolled state.
// Plain JS so it works with the CSP build of Alpine and without it.

const header = document.querySelector('[data-site-header]');

/* ---------- Scrolled state ---------- */
if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
}

/* ---------- Desktop dropdowns ---------- */
const triggers = Array.from(document.querySelectorAll('[data-nav-trigger]'));
const hoverCapable = window.matchMedia('(hover: hover) and (pointer: fine)');

const setOpen = (trigger, open) => {
    trigger.setAttribute('aria-expanded', String(open));
    trigger.parentElement.classList.toggle('is-open', open);
};
const closeAll = (except) => {
    for (const t of triggers) if (t !== except) setOpen(t, false);
};

for (const trigger of triggers) {
    const item = trigger.parentElement;
    let leaveTimer;

    trigger.addEventListener('click', () => {
        const open = trigger.getAttribute('aria-expanded') !== 'true';
        closeAll(trigger);
        setOpen(trigger, open);
    });

    item.addEventListener('mouseenter', () => {
        if (!hoverCapable.matches) return;
        clearTimeout(leaveTimer);
        closeAll(trigger);
        setOpen(trigger, true);
    });
    item.addEventListener('mouseleave', () => {
        if (!hoverCapable.matches) return;
        leaveTimer = setTimeout(() => setOpen(trigger, false), 160);
    });
    item.addEventListener('focusout', (event) => {
        if (!item.contains(event.relatedTarget)) setOpen(trigger, false);
    });
}

document.addEventListener('click', (event) => {
    if (!event.target.closest('.nav-item')) closeAll();
});

/* ---------- Mobile drawer ---------- */
const drawer = document.querySelector('[data-drawer]');
const backdrop = document.querySelector('[data-drawer-backdrop]');
const openButton = document.querySelector('[data-drawer-open]');
const closeButton = document.querySelector('[data-drawer-close]');

const focusables = () => Array.from(drawer.querySelectorAll('a[href], button:not([disabled]), summary'))
    .filter((el) => el.offsetParent !== null);

const openDrawer = () => {
    drawer.hidden = false;
    backdrop.hidden = false;
    requestAnimationFrame(() => {
        drawer.classList.add('is-open');
        backdrop.classList.add('is-open');
    });
    document.documentElement.classList.add('drawer-locked');
    openButton.setAttribute('aria-expanded', 'true');
    setTimeout(() => closeButton.focus(), 60);
};

const closeDrawer = (returnFocus = true) => {
    drawer.classList.remove('is-open');
    backdrop.classList.remove('is-open');
    document.documentElement.classList.remove('drawer-locked');
    openButton.setAttribute('aria-expanded', 'false');
    setTimeout(() => {
        if (!drawer.classList.contains('is-open')) {
            drawer.hidden = true;
            backdrop.hidden = true;
        }
    }, 280);
    if (returnFocus) openButton.focus();
};

if (drawer && openButton) {
    openButton.addEventListener('click', openDrawer);
    closeButton.addEventListener('click', () => closeDrawer());
    backdrop.addEventListener('click', () => closeDrawer());

    drawer.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (link && link.getAttribute('href').includes('#')) closeDrawer(false);
    });

    drawer.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const items = focusables();
        const first = items[0];
        const last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });

    window.matchMedia('(min-width: 960px)').addEventListener('change', (mq) => {
        if (mq.matches && drawer.classList.contains('is-open')) closeDrawer(false);
    });
}

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (drawer?.classList.contains('is-open')) { closeDrawer(); return; }
    const open = triggers.find((t) => t.getAttribute('aria-expanded') === 'true');
    if (open) { setOpen(open, false); open.focus(); }
});

/* ---------- Home pricing tabs ---------- */
for (const tabs of document.querySelectorAll('[data-tabs]')) {
    const buttons = Array.from(tabs.querySelectorAll('[role="tab"]'));
    const panels = buttons.map((b) => document.getElementById(b.getAttribute('aria-controls')));

    const select = (index, focus = false) => {
        buttons.forEach((b, i) => {
            const active = i === index;
            b.setAttribute('aria-selected', String(active));
            b.tabIndex = active ? 0 : -1;
            panels[i].hidden = !active;
        });
        if (focus) buttons[index].focus();
    };

    tabs.classList.add('tabs-ready');
    const fromHash = panels.findIndex((p) => p && `#${p.dataset.anchor}` === window.location.hash);
    const defaultTab = buttons.findIndex((button) => button.getAttribute('aria-selected') === 'true');
    select(fromHash > -1 ? fromHash : Math.max(defaultTab, 0));

    window.addEventListener('hashchange', () => {
        const i = panels.findIndex((p) => p && `#${p.dataset.anchor}` === window.location.hash);
        if (i > -1) { select(i); tabs.scrollIntoView({ block: 'start' }); }
    });

    buttons.forEach((button, i) => {
        button.addEventListener('click', () => select(i));
        button.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowRight') select((i + 1) % buttons.length, true);
            if (event.key === 'ArrowLeft') select((i - 1 + buttons.length) % buttons.length, true);
        });
    });
}

/* ---------- Count-up for hero stats ---------- */
const counters = document.querySelectorAll('[data-count]');
if (counters.length && 'IntersectionObserver' in window && window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
    const io = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            const el = entry.target;
            const target = Number(el.dataset.count);
            const prefix = el.dataset.prefix ?? '';
            const start = performance.now();
            const tick = (now) => {
                const p = Math.min((now - start) / 1100, 1);
                el.textContent = prefix + Math.round(target * (1 - Math.pow(1 - p, 3)));
                if (p < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
            io.unobserve(el);
        }
    }, { threshold: 0.6 });
    counters.forEach((c) => io.observe(c));
}
