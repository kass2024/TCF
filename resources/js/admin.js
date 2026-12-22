import { initTestRecordings } from './test-recording.js';

// Administration interactions. Every block checks for its own markup,
// so the file is safe to load on any page.

const body = document.body;
if (body?.classList.contains('admin-body')) {
    document.documentElement.classList.add('js');
    initSidebar();
    prepareMobileTables();
    initToasts();
    initLiveSearch();
    initGlobalSearch();
    initLightbox();
    initQuestionFilter();
    initSeriesPreview();
    initViewToggle();
    initQuickUpload();
    initMediaField();
    initFileLabels();
    initCopy();
    initConfirm();
    initAutosize();
    initMenus();
    initPlanPreview();
    initSeriesSelection();
    initTrialCountdowns();
}

function initSeriesSelection(root = document) {
    root.querySelectorAll('[data-series-table]').forEach((table) => {
        const all = table.querySelector('[data-select-all]');
        const rows = Array.from(table.querySelectorAll('[data-series-select]'));
        if (!rows.length) return;
        const sync = () => {
            const checked = rows.filter((row) => row.checked).length;
            if (all) {
                all.checked = checked === rows.length;
                all.indeterminate = checked > 0 && checked < rows.length;
            }
        };
        all?.addEventListener('change', () => {
            rows.forEach((row) => { row.checked = all.checked; });
            sync();
        });
        rows.forEach((row) => row.addEventListener('change', sync));
        sync();
    });
}

function initTrialCountdowns() {
    const pad = (value) => String(value).padStart(2, '0');

    const update = () => {
        document.querySelectorAll('[data-trial-countdown]').forEach((element) => {
            const endsAt = Date.parse(element.dataset.endsAt);
            if (Number.isNaN(endsAt)) return;

            const remaining = Math.max(0, Math.floor((endsAt - Date.now()) / 1000));
            if (remaining === 0) {
                element.textContent = 'Essai terminé';
                element.classList.add('is-ended');
                return;
            }

            const hours = Math.floor(remaining / 3600);
            const minutes = Math.floor((remaining % 3600) / 60);
            const seconds = remaining % 60;
            element.textContent = `${pad(hours)} h ${pad(minutes)} min ${pad(seconds)} s`;
        });
    };

    update();
    window.setInterval(update, 1000);
}

/* ---------- Sidebar drawer (mobile / tablet) ---------- */
function initSidebar() {
    const sidebar = document.getElementById('adm-sidebar');
    const openBtn = document.querySelector('[data-adm-open]');
    const backdrop = document.querySelector('.adm-backdrop');
    if (!sidebar || !openBtn) return;

    const wide = window.matchMedia('(min-width: 1200px)');
    const dismiss = sidebar.querySelector('.adm-sidebar-close');
    sidebar.inert = !wide.matches;

    const open = () => {
        sidebar.inert = false;
        sidebar.classList.add('is-open');
        backdrop.hidden = false;
        openBtn.setAttribute('aria-expanded', 'true');
        document.documentElement.style.overflow = 'hidden';
        dismiss?.focus();
    };
    const close = () => {
        const wasOpen = sidebar.classList.contains('is-open');
        sidebar.classList.remove('is-open');
        backdrop.hidden = true;
        openBtn.setAttribute('aria-expanded', 'false');
        document.documentElement.style.overflow = '';
        sidebar.inert = !wide.matches;
        if (wasOpen && !wide.matches) openBtn.focus();
    };
    openBtn.addEventListener('click', open);
    document.querySelectorAll('[data-adm-close]').forEach((el) => el.addEventListener('click', close));
    document.addEventListener('keydown', (event) => {
        if (!sidebar.classList.contains('is-open')) return;
        if (event.key === 'Escape') close();
        if (event.key !== 'Tab') return;
        const focusable = Array.from(sidebar.querySelectorAll('a[href], button:not([disabled])'));
        const first = focusable[0];
        const last = focusable.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    });
    wide.addEventListener('change', close);
}

function prepareMobileTables(root = document) {
    for (const table of root.querySelectorAll('.adm-table')) {
        const headers = Array.from(table.tHead?.rows[0]?.cells ?? []);
        if (!headers.length) continue;
        table.setAttribute('role', 'table');
        table.tHead.setAttribute('role', 'rowgroup');
        table.tHead.rows[0].setAttribute('role', 'row');
        headers.forEach((cell) => cell.setAttribute('role', 'columnheader'));
        for (const section of table.tBodies) {
            section.setAttribute('role', 'rowgroup');
            for (const row of section.rows) {
                row.setAttribute('role', 'row');
                for (const [index, cell] of Array.from(row.cells).entries()) {
                    cell.setAttribute('role', 'cell');
                    if (headers[index]) cell.dataset.column = headers[index].textContent.trim();
                }
            }
        }
        table.classList.add('is-mobile-ready');
    }
}

/* ---------- Toasts ---------- */
function initToasts() {
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        const dismiss = () => {
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 260);
        };
        toast.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);
        if (toast.classList.contains('adm-toast-success')) setTimeout(dismiss, 6000);
    });
}

/* ---------- Live search on list pages ---------- */
// The form keeps working without JS (server-side GET). With JS, results
// refresh as you type: the page is fetched and only the results block swapped.
function initLiveSearch() {
    document.querySelectorAll('form[data-live-search]').forEach((form) => {
        const target = document.getElementById(form.dataset.liveSearch);
        if (!target) return;
        const searchLabel = form.querySelector('.adm-search')
            || (form.id ? document.querySelector(`[form="${form.id}"]`)?.closest('.adm-bank-search') : null);
        let timer;
        let controller;

        const run = async () => {
            const params = new URLSearchParams(new FormData(form));
            for (const [key, value] of [...params]) if (value === '') params.delete(key);
            const url = `${form.action}${params.toString() ? `?${params}` : ''}`;

            controller?.abort();
            controller = new AbortController();
            searchLabel?.classList.add('is-loading');
            target.style.opacity = '.55';
            try {
                const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal });
                if (!response.ok) throw new Error(String(response.status));
                const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                const fresh = doc.getElementById(target.id);
                if (fresh) {
                    target.innerHTML = fresh.innerHTML;
                    prepareMobileTables(target);
                    initCopy(target);
                    initConfirm(target);
                    initMenus(target);
                    initSeriesSelection(target);
                }
                const chip = doc.querySelector('.adm-page-head .adm-chip');
                const currentChip = document.querySelector('.adm-page-head .adm-chip');
                if (chip && currentChip) currentChip.innerHTML = chip.innerHTML;
                history.replaceState(null, '', url);
            } catch (error) {
                if (error.name !== 'AbortError') form.submit();
            } finally {
                searchLabel?.classList.remove('is-loading');
                target.style.opacity = '';
            }
        };

        const onInput = (e) => {
            if (e.target.matches('input[type="search"]')) {
                clearTimeout(timer);
                timer = setTimeout(run, 320);
            }
        };
        const onChange = (e) => {
            if (!e.target.matches('input[type="search"]')) run();
        };
        const onSubmit = (e) => { e.preventDefault(); clearTimeout(timer); run(); };
        form.addEventListener('input', onInput);
        form.addEventListener('change', onChange);
        form.addEventListener('submit', onSubmit);
        if (form.id) {
            document.addEventListener('input', (e) => {
                if (e.target.getAttribute?.('form') === form.id) onInput(e);
            });
            document.addEventListener('change', (e) => {
                if (e.target.getAttribute?.('form') === form.id) onChange(e);
            });
        }
    });
}

/* ---------- Global search (top bar, Ctrl/Cmd + K) ---------- */
function initGlobalSearch() {
    const root = document.querySelector('[data-global-search]');
    if (!root) return;
    const input = root.querySelector('[data-global-input]');
    const panel = root.querySelector('[data-global-results]');
    let timer;
    let controller;
    let active = -1;

    const escape = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const highlight = (text, term) => {
        const safe = escape(text);
        const t = term.trim().replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        return t ? safe.replace(new RegExp(`(${escape(t)})`, 'ig'), '<mark>$1</mark>') : safe;
    };
    const items = () => [...panel.querySelectorAll('.adm-search-item')];
    const setActive = (i) => {
        const list = items();
        active = list.length ? (i + list.length) % list.length : -1;
        list.forEach((el, idx) => el.classList.toggle('is-active', idx === active));
        list[active]?.scrollIntoView({ block: 'nearest' });
    };
    const close = () => { panel.hidden = true; active = -1; };

    const search = async () => {
        const term = input.value.trim();
        if (term.length < 2) { close(); return; }
        controller?.abort();
        controller = new AbortController();
        try {
            const res = await fetch(`${root.dataset.endpoint}?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });
            const data = await res.json();
            if (!data.groups?.length) {
                panel.innerHTML = `<p class="adm-search-empty">Aucun résultat pour « ${escape(term)} »</p>`;
            } else {
                panel.innerHTML = data.groups.map((group) => `
                    <div class="adm-search-group"><p>${escape(group.label)}</p>
                    ${group.items.map((item) => `
                        <a class="adm-search-item" href="${escape(item.url)}" role="option">
                            <span class="icon icon-${escape(item.icon)}" aria-hidden="true"></span>
                            <span><strong>${highlight(item.title, term)}</strong><small>${highlight(item.meta ?? '', term)}</small></span>
                        </a>`).join('')}
                    </div>`).join('');
            }
            panel.hidden = false;
            active = -1;
        } catch (error) {
            if (error.name !== 'AbortError') close();
        }
    };

    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 220); });
    input.addEventListener('focus', () => { if (panel.innerHTML.trim() && input.value.trim().length >= 2) panel.hidden = false; });
    input.addEventListener('keydown', (e) => {
        if (panel.hidden) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
        if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
        if (e.key === 'Enter' && active > -1) { e.preventDefault(); items()[active].click(); }
        if (e.key === 'Escape') { close(); input.blur(); }
    });
    document.addEventListener('click', (e) => { if (!root.contains(e.target)) close(); });
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); input.focus(); input.select(); }
        if (e.key === '/' && !e.target.closest('input, textarea, select, [contenteditable]')) { e.preventDefault(); input.focus(); }
    });
}

/* ---------- Image lightbox ---------- */
function initLightbox() {
    const box = document.querySelector('[data-lightbox]');
    if (!box) return;
    const img = box.querySelector('[data-lightbox-img]');
    const caption = box.querySelector('[data-lightbox-caption]');
    const count = box.querySelector('[data-lightbox-count]');
    const openLink = box.querySelector('[data-lightbox-open]');
    const prev = box.querySelector('[data-lightbox-prev]');
    const next = box.querySelector('[data-lightbox-next]');
    let list = [];
    let index = 0;
    let lastFocus = null;

    const visibleItems = () => [...document.querySelectorAll('[data-lightbox-item]')]
        .filter((el) => !el.closest('[hidden]') && el.dataset.src);

    const show = (i) => {
        index = (i + list.length) % list.length;
        const item = list[index];
        img.src = item.dataset.src;
        img.alt = item.dataset.caption || '';
        caption.textContent = item.dataset.caption || '';
        openLink.href = item.dataset.src;
        count.textContent = list.length > 1 ? `${index + 1} / ${list.length}` : '';
        prev.hidden = next.hidden = list.length < 2;
        img.style.animation = 'none';
        void img.offsetWidth;
        img.style.animation = '';
    };
    const open = (trigger) => {
        list = visibleItems();
        lastFocus = trigger;
        box.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        show(Math.max(0, list.indexOf(trigger)));
        box.querySelector('[data-lightbox-close]').focus();
    };
    const close = () => {
        box.hidden = true;
        img.removeAttribute('src');
        document.documentElement.style.overflow = '';
        lastFocus?.focus();
    };

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-lightbox-item]');
        if (!trigger) return;
        e.preventDefault();
        open(trigger);
    });
    box.querySelector('[data-lightbox-close]').addEventListener('click', close);
    img.addEventListener('click', close);
    box.addEventListener('click', (e) => { if (e.target === box || e.target.classList.contains('adm-lightbox-stage')) close(); });
    prev.addEventListener('click', () => show(index - 1));
    next.addEventListener('click', () => show(index + 1));
    document.addEventListener('keydown', (e) => {
        if (box.hidden) return;
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowLeft') show(index - 1);
        if (e.key === 'ArrowRight') show(index + 1);
    });
    let startX = null;
    box.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', (e) => {
        if (startX === null) return;
        const dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1));
        startX = null;
    });
}

/* ---------- Instant filter on the question gallery ---------- */
function initQuestionFilter() {
    const scope = document.querySelector('[data-filter-scope]');
    if (!scope) return;
    const input = scope.querySelector('[data-filter-input]');
    const chips = scope.querySelector('[data-filter-chips]');
    const items = [...scope.querySelectorAll('[data-filter-item]')];
    const counter = scope.querySelector('[data-filter-count]');
    const empty = scope.querySelector('[data-filter-empty]');
    const normalize = (s) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    const apply = () => {
        const term = normalize(input.value.trim());
        const mode = chips.querySelector('input:checked')?.value ?? 'all';
        let shown = 0;
        for (const item of items) {
            const text = normalize(item.dataset.search || '');
            const matchesText = !term || text.includes(term) || item.querySelector('.adm-qnum')?.textContent.trim() === term;
            const matchesMode = mode === 'all'
                || (item.dataset.group !== undefined && item.dataset.group === mode)
                || (mode === 'image' && item.dataset.hasImage === '1')
                || (mode === 'noimage' && item.dataset.hasImage === '0')
                || (mode === 'incomplete' && item.dataset.incomplete === '1');
            item.hidden = !(matchesText && matchesMode);
            if (!item.hidden) shown++;
        }
        scope.querySelectorAll('[data-filter-group]').forEach((group) => {
            group.hidden = !group.querySelector('[data-filter-item]:not([hidden])');
        });
        const noun = scope.dataset.filterNoun || 'question';
        counter.textContent = term || mode !== 'all' ? `${shown} ${noun}${shown > 1 ? 's' : ''} affiché${noun === 'question' ? 'e' : ''}${shown > 1 ? 's' : ''} sur ${items.length}` : '';
        empty.hidden = shown > 0 || !items.length;
    };
    input.addEventListener('input', apply);
    chips.addEventListener('change', apply);
}

function initSeriesPreview() {
    const workspace = document.querySelector('[data-series-workspace]');
    if (!workspace) return;
    const preview = workspace.querySelector('[data-series-preview]');

    workspace.addEventListener('click', (event) => {
        const button = event.target.closest('[data-series-select]');
        if (!button) return;
        const template = button.parentElement.querySelector('[data-series-template]');
        for (const selected of workspace.querySelectorAll('[data-series-select][aria-pressed="true"]')) {
            selected.setAttribute('aria-pressed', 'false');
        }
        button.setAttribute('aria-pressed', 'true');
        preview.querySelector('audio')?.pause();
        preview.replaceChildren(template.content.cloneNode(true));
        initTestRecordings(preview);
        if (window.matchMedia('(max-width: 760px)').matches) preview.scrollIntoView({ block: 'start' });
    });
}

/* ---------- Grid / list toggle (remembered per browser) ---------- */
function initViewToggle() {
    document.querySelectorAll('[data-view-toggle]').forEach((toggle) => {
        const key = `adm-view-${toggle.dataset.viewToggle}`;
        const target = document.querySelector(`[data-view-target="${toggle.dataset.viewToggle}"]`);
        if (!target) return;
        const set = (view) => {
            target.classList.toggle('is-list', view === 'list');
            toggle.querySelectorAll('[data-view]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.view === view)));
            try { localStorage.setItem(key, view); } catch { /* storage unavailable */ }
        };
        const defaultView = toggle.dataset.defaultView || 'grid';
        let saved = defaultView;
        try { saved = localStorage.getItem(key) || defaultView; } catch { /* ignore */ }
        set(saved);
        toggle.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-view]');
            if (btn) set(btn.dataset.view);
        });
    });
}

/* ---------- Quick image replacement on question cards ---------- */
const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
function initQuickUpload() {
    document.querySelectorAll('form[data-quick-upload]').forEach((form) => {
        const input = form.querySelector('input[type="file"]');
        const card = form.closest('[data-dropzone]');
        const send = () => {
            if (!input.files.length) return;
            if (!IMAGE_TYPES.includes(input.files[0].type)) { alert('Format non pris en charge. Utilisez JPG, PNG, WebP ou GIF.'); return; }
            card?.classList.add('is-uploading');
            form.submit();
        };
        input.addEventListener('change', send);

        if (!card) return;
        let depth = 0;
        card.addEventListener('dragenter', (e) => { if (hasFiles(e)) { depth++; card.classList.add('is-dragover'); e.preventDefault(); } });
        card.addEventListener('dragover', (e) => { if (hasFiles(e)) e.preventDefault(); });
        card.addEventListener('dragleave', () => { if (--depth <= 0) { depth = 0; card.classList.remove('is-dragover'); } });
        card.addEventListener('drop', (e) => {
            if (!hasFiles(e)) return;
            e.preventDefault();
            depth = 0;
            card.classList.remove('is-dragover');
            const dt = new DataTransfer();
            dt.items.add(e.dataTransfer.files[0]);
            input.files = dt.files;
            send();
        });
    });
}
const hasFiles = (e) => [...(e.dataTransfer?.types || [])].includes('Files');

/* ---------- Image field in the question editor (preview before saving) ---------- */
function initMediaField() {
    document.querySelectorAll('[data-media-field]').forEach((field) => {
        const input = field.querySelector('[data-media-input]');
        const zone = field.querySelector('[data-dropzone-input]');
        const preview = field.querySelector('[data-media-preview]');
        const img = field.querySelector('[data-media-img]');
        const badge = field.querySelector('[data-media-badge]');
        const name = field.querySelector('[data-media-name]');
        if (!input || !zone) return;

        const showFile = (file) => {
            if (!file) return;
            if (!IMAGE_TYPES.includes(file.type)) { alert('Format non pris en charge. Utilisez JPG, PNG, WebP ou GIF.'); input.value = ''; return; }
            const url = URL.createObjectURL(file);
            img.src = url;
            img.hidden = false;
            preview.classList.remove('is-empty');
            const link = preview.querySelector('a[data-lightbox-item]');
            if (link) { link.dataset.src = url; link.href = url; }
            badge.hidden = false;
            name.textContent = `${file.name} · ${(file.size / 1024 / 1024).toFixed(2)} Mo`;
            const remove = field.querySelector('input[name="remove_image"]');
            if (remove) remove.checked = false;
        };
        input.addEventListener('change', () => showFile(input.files[0]));
        zone.addEventListener('dragover', (e) => { if (hasFiles(e)) { e.preventDefault(); zone.classList.add('is-dragover'); } });
        zone.addEventListener('dragleave', () => zone.classList.remove('is-dragover'));
        zone.addEventListener('drop', (e) => {
            if (!hasFiles(e)) return;
            e.preventDefault();
            zone.classList.remove('is-dragover');
            const dt = new DataTransfer();
            dt.items.add(e.dataTransfer.files[0]);
            input.files = dt.files;
            showFile(input.files[0]);
        });
    });
}

function initFileLabels() {
    document.querySelectorAll('[data-file-input]').forEach((input) => {
        const label = input.closest('label')?.querySelector('[data-file-label]');
        input.addEventListener('change', () => { if (label && input.files[0]) label.textContent = input.files[0].name; });
    });
}

/* ---------- Small helpers ---------- */
function initCopy(root = document) {
    root.querySelectorAll('[data-copy]').forEach((btn) => {
        if (btn.dataset.bound) return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.copy);
                btn.classList.add('is-copied');
                setTimeout(() => btn.classList.remove('is-copied'), 1400);
            } catch { /* clipboard unavailable */ }
        });
    });
}

function initConfirm(root = document) {
    root.querySelectorAll('[data-confirm]').forEach((btn) => {
        if (btn.dataset.boundConfirm) return;
        btn.dataset.boundConfirm = '1';
        btn.addEventListener('click', (e) => { if (!confirm(btn.dataset.confirm)) e.preventDefault(); });
    });
}

function initAutosize() {
    document.querySelectorAll('textarea[data-autosize]').forEach((ta) => {
        const fit = () => { ta.style.height = 'auto'; ta.style.height = `${Math.min(ta.scrollHeight + 2, 600)}px`; };
        ta.addEventListener('input', fit);
        fit();
    });
}

function initMenus(root = document) {
    // Close other popover menus when one opens, and on outside click.
    root.querySelectorAll('details.adm-menu').forEach((menu) => {
        if (menu.dataset.boundMenu) return;
        menu.dataset.boundMenu = '1';
        menu.addEventListener('toggle', () => {
            if (menu.open) document.querySelectorAll('details.adm-menu[open]').forEach((m) => { if (m !== menu) m.open = false; });
        });
    });
    if (root === document) {
        document.addEventListener('click', (e) => {
            document.querySelectorAll('details.adm-menu[open]').forEach((m) => { if (!m.contains(e.target)) m.open = false; });
        });
    }
}

/* ---------- Plan editor: live preview + quick durations ---------- */
function initPlanPreview() {
    const form = document.querySelector('[data-plan-form]');
    if (!form) return;
    const out = (key) => document.querySelector(`[data-preview-out="${key}"]`);
    const changed = document.querySelector('[data-preview-change]');
    const initial = new FormData(form);
    const durationLabel = (v) => {
        const n = parseInt(v, 10);
        if (Number.isNaN(n)) return '—';
        return n === 0 ? 'Sans limite de durée' : n === 1 ? '1 jour' : `${n} jours`;
    };
    const formatPrice = (v) => {
        const clean = String(v).trim().replace('.', ',');
        if (!/^\d{1,6}(,\d{1,2})?$/.test(clean)) return clean || '—';
        const [w, f = ''] = clean.split(',');
        return `${Number(w).toLocaleString('fr-FR')},${(f + '00').slice(0, 2)}`;
    };
    const update = () => {
        const name = form.querySelector('[data-preview="name"]');
        const price = form.querySelector('[data-preview="price"]');
        const duration = form.querySelector('[data-preview="duration"]');
        out('name').textContent = name.value.trim() || '—';
        out('price').textContent = formatPrice(price.value);
        out('duration').textContent = durationLabel(duration.value);
        const description = form.querySelector('[data-preview="description"]');
        const features = form.querySelector('[data-preview="features"]');
        const descriptionOut = out('description');
        const featuresOut = out('features');
        if (descriptionOut) {
            descriptionOut.textContent = description?.value.trim() || '';
            descriptionOut.hidden = !description?.value.trim();
        }
        if (featuresOut && features) {
            featuresOut.innerHTML = '';
            features.value.split(/\r?\n/).map((line) => line.trim()).filter(Boolean).forEach((feature) => {
                const li = document.createElement('li');
                const icon = document.createElement('span');
                icon.className = 'icon icon-check';
                icon.setAttribute('aria-hidden', 'true');
                li.append(icon, document.createTextNode(feature));
                featuresOut.append(li);
            });
        }
        const dirty = [...new FormData(form)].some(([k, v]) => initial.get(k) !== v);
        if (changed) changed.hidden = !dirty;
        form.querySelectorAll('[data-set-duration]').forEach((b) => b.classList.toggle('is-active', b.dataset.setDuration === duration.value));
    };
    form.addEventListener('input', update);
    form.querySelectorAll('[data-set-duration]').forEach((btn) => btn.addEventListener('click', () => {
        form.querySelector('[data-preview="duration"]').value = btn.dataset.setDuration;
        update();
    }));
    update();
}
