/**
 * Points d'entrée de la médiathèque (chargés à la demande : Vue n'est téléchargé
 * que sur la page Médiathèque ou à l'ouverture du sélecteur de médias).
 */
import { createApp, h } from 'vue';
import MediaLibrary from './MediaLibrary.vue';

function readConfig() {
    const node = document.getElementById('wx-media-config');
    return node ? JSON.parse(node.textContent) : null;
}

export function mountLibrary(el) {
    const config = JSON.parse(el.dataset.config || 'null') ?? readConfig();
    const app = createApp(MediaLibrary, { config, mode: 'page' });
    app.mount(el);
    return app;
}

/**
 * Ouvre le sélecteur dans une fenêtre modale.
 * @returns {Promise<Array|null>} fichiers choisis, ou null si annulé
 */
export function openPicker({ multiple = false, kind = '', title = 'Choisir dans la médiathèque' } = {}) {
    const config = readConfig();
    if (!config) return Promise.resolve(null);
    const opener = document.activeElement;

    return new Promise((resolve) => {
        const dialog = document.createElement('dialog');
        dialog.className = 'modal wx-media-dialog';
        dialog.setAttribute('aria-label', title);
        const box = document.createElement('div');
        box.className = 'modal-body flex max-h-[88vh] w-[min(72rem,96vw)] flex-col';
        const heading = document.createElement('h2');
        heading.className = 'mb-2 text-base';
        heading.textContent = title;
        const mountPoint = document.createElement('div');
        mountPoint.className = 'min-h-0 flex-1 overflow-y-auto';
        box.append(heading, mountPoint);
        dialog.append(box);
        document.body.append(dialog);

        let settled = false;
        const close = (result) => {
            if (settled) return;
            settled = true;
            app.unmount();
            dialog.close();
            dialog.remove();
            opener?.focus?.();
            resolve(result);
        };
        const app = createApp({
            render: () => h(MediaLibrary, { config, mode: 'picker', multiple, kind, onPick: (files) => close(files), onCancel: () => close(null) }),
        });
        app.mount(mountPoint);
        dialog.addEventListener('cancel', (e) => { e.preventDefault(); close(null); });
        dialog.showModal();
    });
}
