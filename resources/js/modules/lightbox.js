/**
 * Visionneuse plein écran pour la galerie, basée sur <dialog> (piège du focus
 * et touche Échap natifs). Navigation : flèches, clavier ← →, balayage.
 */
export function initLightbox() {
    const links = [...document.querySelectorAll('[data-lightbox]')];
    if (!links.length) return;

    const dialog = document.createElement('dialog');
    dialog.className = 'lightbox';
    dialog.setAttribute('aria-label', 'Visionneuse de photos');
    dialog.innerHTML = `
        <p class="sr-only" aria-live="polite" data-lb-status></p>
        <span class="absolute left-4 top-5 text-sm font-bold text-on-inverse-muted" data-lb-counter></span>
        <figure class="lightbox-figure"><img alt="" data-lb-img></figure>
        <p class="lightbox-caption" data-lb-caption></p>
        <button type="button" class="lightbox-btn right-4 top-4" data-lb-close aria-label="Fermer la visionneuse">${icon('x')}</button>
        <button type="button" class="lightbox-btn left-3 top-1/2 -translate-y-1/2" data-lb-prev aria-label="Photo précédente">${icon('left')}</button>
        <button type="button" class="lightbox-btn right-3 top-1/2 -translate-y-1/2" data-lb-next aria-label="Photo suivante">${icon('right')}</button>`;
    document.body.appendChild(dialog);

    const img = dialog.querySelector('[data-lb-img]');
    const caption = dialog.querySelector('[data-lb-caption]');
    const counter = dialog.querySelector('[data-lb-counter]');
    const status = dialog.querySelector('[data-lb-status]');
    let group = [], index = 0;

    const show = (i) => {
        index = (i + group.length) % group.length;
        const link = group[index];
        img.src = link.href;
        img.alt = link.querySelector('img')?.alt || '';
        caption.textContent = link.dataset.caption || '';
        counter.textContent = `${index + 1} / ${group.length}`;
        status.textContent = `Photo ${index + 1} sur ${group.length}. ${link.dataset.caption || ''}`;
        const multi = group.length > 1;
        dialog.querySelector('[data-lb-prev]').hidden = !multi;
        dialog.querySelector('[data-lb-next]').hidden = !multi;
    };

    links.forEach((link) => link.addEventListener('click', (e) => {
        e.preventDefault();
        group = links.filter((l) => l.dataset.lightbox === link.dataset.lightbox);
        show(group.indexOf(link));
        dialog.showModal();
        document.body.style.overflow = 'hidden';
    }));
    dialog.addEventListener('close', () => { document.body.style.overflow = ''; img.removeAttribute('src'); });
    dialog.querySelector('[data-lb-close]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-lb-prev]').addEventListener('click', () => show(index - 1));
    dialog.querySelector('[data-lb-next]').addEventListener('click', () => show(index + 1));
    dialog.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') show(index - 1);
        if (e.key === 'ArrowRight') show(index + 1);
    });
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    let startX = null;
    dialog.addEventListener('pointerdown', (e) => { startX = e.clientX; });
    dialog.addEventListener('pointerup', (e) => {
        if (startX !== null && Math.abs(e.clientX - startX) > 50) show(index + (e.clientX < startX ? 1 : -1));
        startX = null;
    });
}

function icon(name) {
    const paths = { x: 'M18 6 6 18M6 6l12 12', left: 'm15 18-6-6 6-6', right: 'm9 18 6-6-6-6' };
    return `<svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="${paths[name]}"/></svg>`;
}
