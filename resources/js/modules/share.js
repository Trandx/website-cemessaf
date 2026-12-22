/** Partage d'article : partage natif du téléphone si disponible, sinon copie du lien. */
export function initShare() {
    document.querySelectorAll('[data-share-native]').forEach((btn) => {
        if (!navigator.share) { btn.hidden = true; return; }
        btn.addEventListener('click', () => navigator.share({ title: btn.dataset.title, url: btn.dataset.url }).catch(() => {}));
    });
    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.copy);
                const label = btn.querySelector('[data-copy-label]');
                const before = label.textContent;
                label.textContent = 'Lien copié';
                setTimeout(() => { label.textContent = before; }, 2000);
            } catch { /* presse-papiers indisponible */ }
        });
    });
}
