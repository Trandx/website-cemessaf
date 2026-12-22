/** Menu mobile plein écran et menus déroulants accessibles au clavier. */
export function initNavigation() {
    const panel = document.getElementById('mobile-panel');
    const openers = document.querySelectorAll('[data-menu-open]');
    const closers = document.querySelectorAll('[data-menu-close]');
    let lastFocus = null;

    const close = () => {
        if (!panel?.hasAttribute('data-open')) return;
        panel.removeAttribute('data-open');
        panel.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        openers.forEach((b) => b.setAttribute('aria-expanded', 'false'));
        lastFocus?.focus();
    };
    const open = () => {
        lastFocus = document.activeElement;
        panel.setAttribute('data-open', '');
        panel.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        openers.forEach((b) => b.setAttribute('aria-expanded', 'true'));
        panel.querySelector('a, button')?.focus();
    };

    openers.forEach((b) => b.addEventListener('click', open));
    closers.forEach((b) => b.addEventListener('click', close));
    panel?.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') close();
        if (e.key !== 'Tab') return;
        const items = [...panel.querySelectorAll('a[href], button:not([disabled])')];
        const first = items[0], last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (m) => m.matches && close());

    // Menus déroulants (bureau)
    document.querySelectorAll('[data-dropdown]').forEach((root) => {
        const button = root.querySelector('[data-dropdown-button]');
        const menu = root.querySelector('[data-dropdown-menu]');
        const set = (state) => { button.setAttribute('aria-expanded', String(state)); menu.hidden = !state; };
        button.addEventListener('click', () => set(menu.hidden));
        root.addEventListener('keydown', (e) => { if (e.key === 'Escape') { set(false); button.focus(); } });
        document.addEventListener('click', (e) => { if (!root.contains(e.target)) set(false); });
        root.addEventListener('focusout', (e) => { if (!root.contains(e.relatedTarget)) set(false); });
    });
}
