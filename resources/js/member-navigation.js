const opener = document.querySelector('[data-portal-menu]');
const drawer = document.querySelector('[data-portal-drawer]');

if (opener && drawer) {
    const desktop = window.matchMedia('(min-width: 1100px)');

    opener.addEventListener('click', () => {
        drawer.showModal();
        opener.setAttribute('aria-expanded', 'true');
    });

    drawer.addEventListener('click', (event) => {
        if (event.target === drawer) drawer.close();
    });

    drawer.addEventListener('close', () => {
        opener.setAttribute('aria-expanded', 'false');
        if (!desktop.matches) opener.focus();
    });

    desktop.addEventListener('change', () => {
        if (!desktop.matches || !drawer.open) return;

        drawer.close();
        document.querySelector('.portal-sidebar nav [aria-current="page"]')?.focus();
    });
}
