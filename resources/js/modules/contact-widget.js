/** Bouton de contact flottant : ouverture du panneau des canaux (clavier et lecteurs d'écran). */
export function initContactWidget() {
    const root = document.querySelector('[data-contact-widget]');
    if (!root) return;
    const toggle = root.querySelector('[data-contact-toggle]');
    const panel = root.querySelector('#contact-panel');
    const set = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) panel.querySelector('a, button')?.focus();
    };
    toggle.addEventListener('click', () => set(panel.hidden));
    root.querySelector('[data-contact-close]')?.addEventListener('click', () => { set(false); toggle.focus(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) { set(false); toggle.focus(); } });
    document.addEventListener('click', (e) => { if (!root.contains(e.target)) set(false); });
}
