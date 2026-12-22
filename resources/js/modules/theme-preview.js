/**
 * Aperçu en direct du thème : la page publique affichée dans l'iframe de
 * l'administration reçoit les variables CSS modifiées (même origine uniquement).
 */
export function initThemePreview() {
    if (!document.body.hasAttribute('data-theme-preview') || window.parent === window) return;
    window.addEventListener('message', (e) => {
        if (e.origin !== window.location.origin || e.data?.type !== 'webx-theme') return;
        const root = document.documentElement;
        [...root.style].filter((k) => k.startsWith('--')).forEach((k) => root.style.removeProperty(k));
        const apply = (vars) => Object.entries(vars || {}).forEach(([k, v]) => {
            if (/^--[a-z0-9-]+$/.test(k)) root.style.setProperty(k, String(v));
        });
        apply(e.data.vars);
        apply(e.data.dark);
        root.style.colorScheme = e.data.dark ? 'dark' : 'light';
    });
    window.parent.postMessage({ type: 'webx-theme-ready' }, window.location.origin);
}
