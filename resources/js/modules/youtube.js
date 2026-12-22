/**
 * Lecteur YouTube à chargement différé (« façade »).
 * Aucune ressource YouTube n'est chargée avant le clic : la page reste légère
 * et aucun cookie tiers n'est déposé tant que la vidéo n'est pas lancée.
 * Le lecteur officiel est intégré via youtube-nocookie.com.
 */
export function initYouTube() {
    // Miniatures des listes : si elles ne se chargent pas, on laisse apparaître le fond neutre.
    document.querySelectorAll('img[data-yt-thumb]').forEach((img) => {
        const drop = () => img.remove();
        img.addEventListener('error', drop);
        if (img.complete && img.naturalWidth === 0) drop();
    });

    document.querySelectorAll('[data-yt]').forEach((box) => {
        const img = box.querySelector('img');
        const hideBroken = () => img?.remove();
        if (img) {
            img.addEventListener('error', hideBroken);
            if (img.complete && img.naturalWidth === 0) hideBroken();
        }
        box.querySelector('.yt-play')?.addEventListener('click', () => play(box));
    });
}

function play(box) {
    const id = box.dataset.yt;
    if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return;
    const iframe = document.createElement('iframe');
    iframe.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&modestbranding=1`;
    iframe.title = box.dataset.title || 'Lecteur vidéo YouTube';
    iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
    iframe.allowFullscreen = true;
    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
    box.replaceChildren(iframe);
    iframe.focus();
}
