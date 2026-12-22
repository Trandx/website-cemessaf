/**
 * Aperçu en direct du thème : la page publique affichée dans l'iframe de
 * l'administration reçoit les variables CSS modifiées (même origine uniquement).
 */
export function initThemePreview() {
    if (!document.body.hasAttribute('data-theme-preview') || window.parent === window) return;
    window.addEventListener('message', (e) => {
        if (e.origin !== window.location.origin || e.data?.type !== 'webx-theme') return;
        Object.entries(e.data.vars || {}).forEach(([k, v]) => {
            if (/^--[a-z0-9-]+$/.test(k)) document.documentElement.style.setProperty(k, String(v));
        });
    });
    window.parent.postMessage({ type: 'webx-theme-ready' }, window.location.origin);
}
