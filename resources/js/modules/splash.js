/**
 * Splash screen du site public : affiché au premier chargement de la session,
 * retiré dès que la page est prête (durée minimale pour laisser l'animation
 * se jouer, plafond de sécurité). Un clic ou Échap le ferme immédiatement.
 * Si JavaScript échoue, une animation CSS le retire après 3,2 s.
 */
const MIN_MS = 850;
const MAX_MS = 2600;

export function initSplash() {
    const splash = document.getElementById('site-splash');
    if (!splash || document.documentElement.classList.contains('splash-seen')) return;
    const started = performance.now();
    let done = false;

    const hide = () => {
        if (done) return;
        done = true;
        splash.setAttribute('data-done', '');
        try { sessionStorage.setItem('wx-splash', '1'); } catch { /* navigation privée */ }
        setTimeout(() => splash.remove(), 500);
    };
    const whenReady = () => setTimeout(hide, Math.max(0, MIN_MS - (performance.now() - started)));

    if (document.readyState === 'complete') whenReady();
    else window.addEventListener('load', whenReady, { once: true });
    setTimeout(hide, MAX_MS);
    splash.addEventListener('click', hide);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') hide(); }, { once: true });
}
