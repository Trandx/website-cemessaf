/**
 * Module de prise de rendez-vous : menu horizontal (Appel / WhatsApp / Formulaire)
 * en onglets accessibles, et composition du message WhatsApp selon le contexte.
 * Sans JavaScript, chaque onglet est une page (?mode=…) et le lien WhatsApp passe par le serveur.
 */
export function initAppointments() {
    const root = document.querySelector('[data-appointment-tabs]');
    if (!root) return;
    const tabs = [...root.querySelectorAll('[role="tab"]')];
    const panels = tabs.map((t) => document.getElementById(t.getAttribute('aria-controls')));

    const select = (tab, focus = true) => {
        tabs.forEach((t, i) => {
            const on = t === tab;
            t.setAttribute('aria-selected', String(on));
            t.tabIndex = on ? 0 : -1;
            panels[i].hidden = !on;
        });
        if (focus) tab.focus();
        history.replaceState(null, '', tab.getAttribute('href'));
    };
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', (e) => { e.preventDefault(); select(tab, false); });
        tab.addEventListener('keydown', (e) => {
            const delta = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
            if (delta) { e.preventDefault(); select(tabs[(i + delta + tabs.length) % tabs.length]); }
            if (e.key === 'Home') { e.preventDefault(); select(tabs[0]); }
            if (e.key === 'End') { e.preventDefault(); select(tabs[tabs.length - 1]); }
        });
    });

    // WhatsApp : message prérempli selon le centre, le motif et la date choisis.
    const wa = document.querySelector('[data-wa-form]');
    if (wa) {
        const preview = wa.querySelector('[data-wa-preview]');
        const button = wa.querySelector('[data-wa-open]');
        const compose = () => {
            const profile = wa.querySelector('[name="profil"]:checked') || wa.querySelector('[name="profil"]');
            const number = profile?.dataset.wa;
            const reason = wa.querySelector('[name="motif"]').value;
            const date = wa.querySelector('[name="date"]').value;
            const extra = wa.querySelector('[name="precision"]').value.trim();
            let text = wa.dataset.template;
            if (reason) text += ` Motif : ${reason}.`;
            if (date) text += ` Date souhaitée : ${new Date(date + 'T12:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' })}.`;
            if (extra) text += ` ${extra}`;
            preview.textContent = text;
            if (number) button.href = `https://wa.me/${number}?text=${encodeURIComponent(text)}`;
        };
        wa.addEventListener('input', compose);
        wa.addEventListener('change', compose);
        compose();
    }
}
