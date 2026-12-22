/**
 * Web-X — scripts du back-office.
 */
import QRCode from 'qrcode';
import { initAjax } from './admin/ajax';
import { initAdminSplash, initDropdowns, initAutosubmit, initRepeaters, initSocial, initCustomization, initAppointmentForm, initSortable, initMediaLibrary, initMediaPickers, initMenuEditor, initStorageTest, initConditionalFields } from './admin/webx';

initAdminSplash();

const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());
import { csrf, fresh } from './admin/dom';

ready(() => {
    // Une seule fois : gestionnaires globaux
    initSidebar();
    initConfirm();
    initDropdowns();
    initMediaPickers();
    // À chaque page (y compris après une navigation dynamique) : initialisations idempotentes
    initPage();
    initAjax(initPage);
});

function initPage() {
    initImagePreview();
    initMarkdown();
    initQr();
    initYouTubeField();
    initCounters();
    initFlash();
    initAutosubmit();
    initRepeaters();
    initSocial();
    initCustomization();
    initAppointmentForm();
    initSortable();
    initMediaLibrary();
    initMenuEditor();
    initConditionalFields();
    initStorageTest();
    // Miniatures YouTube indisponibles : on laisse apparaître le fond neutre.
    document.querySelectorAll('img[data-yt-thumb]').forEach((img) => {
        img.addEventListener('error', () => img.remove());
        if (img.complete && img.naturalWidth === 0) img.remove();
    });
}

/** Barre latérale repliable sur mobile. */
function initSidebar() {
    const sidebar = document.getElementById('admin-sidebar');
    if (!sidebar) return;
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const toggles = () => document.querySelectorAll('[data-sidebar-toggle]');
    const set = (open) => {
        sidebar.toggleAttribute('data-open', open);
        if (backdrop) backdrop.hidden = !open;
        toggles().forEach((b) => b.setAttribute('aria-expanded', String(open)));
        if (open) sidebar.querySelector('[aria-current="page"], a, summary')?.focus({ preventScroll: true });
    };
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-sidebar-toggle]')) set(!sidebar.hasAttribute('data-open'));
        else if (e.target.closest('[data-sidebar-backdrop]')) set(false);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.hasAttribute('data-open')) {
            set(false);
            document.querySelector('header [data-sidebar-toggle]')?.focus();
        }
    });
    // Accordéon : un seul espace ouvert (repli pour les navigateurs sans <details name>).
    sidebar.addEventListener('toggle', (e) => {
        if (!e.target.open || !e.target.matches('details[name="wx-nav-space"]')) return;
        sidebar.querySelectorAll('details[name="wx-nav-space"][open]').forEach((d) => { if (d !== e.target) d.open = false; });
    }, true);
    // Navigation dynamique : le menu mobile se referme après un changement de page.
    new MutationObserver(() => { if (!sidebar.hasAttribute('data-open') && backdrop) backdrop.hidden = true; })
        .observe(sidebar, { attributes: true, attributeFilter: ['data-open'] });
}

/** Confirmation des actions sensibles via une boîte de dialogue accessible (pas d'alerte navigateur). */
function initConfirm() {
    const dialog = document.getElementById('confirm-dialog');
    if (!dialog) return;
    let pending = null;
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form.matches('[data-confirm]')) return;
        if (form.dataset.confirmed) { delete form.dataset.confirmed; return; } // confirmé : envoi (classique ou dynamique)
        e.preventDefault();
        pending = form;
        dialog.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
        dialog.querySelector('[data-confirm-accept]').textContent = form.dataset.confirmLabel || 'Confirmer';
        dialog.showModal();
    });
    dialog.querySelector('[data-confirm-accept]').addEventListener('click', () => {
        if (!pending) return;
        pending.dataset.confirmed = '1';
        dialog.close();
        pending.requestSubmit();
    });
    dialog.querySelector('[data-confirm-cancel]').addEventListener('click', () => dialog.close());
}

/** Aperçu immédiat de l'image choisie avant envoi. */
function initImagePreview() {
    fresh('input[type=file][data-preview]', 'preview').forEach((input) => {
        input.addEventListener('change', () => {
            const target = document.querySelector(input.dataset.preview);
            const file = input.files?.[0];
            if (!target || !file || !file.type.startsWith('image/')) return;
            target.src = URL.createObjectURL(file);
            target.hidden = false;
            target.closest('[data-preview-box]')?.querySelector('[data-preview-empty]')?.setAttribute('hidden', '');
        });
    });
}

/**
 * Éditeur Markdown : barre d'outils et aperçu en fenêtre modale.
 * L'aperçu est rendu par le serveur avec le moteur du site public (HTML assaini) ;
 * la modale n'affiche que ce rendu. Le texte reste modifiable dans son champ.
 */
function initMarkdown() {
    document.querySelectorAll('[data-markdown]:not([data-md-ready])').forEach((root) => {
        root.dataset.mdReady = '1';
        const textarea = root.querySelector('textarea');
        const changed = () => textarea.dispatchEvent(new Event('input', { bubbles: true }));
        const wrap = (before, after = before, placeholder = 'texte') => {
            const { selectionStart: s, selectionEnd: e, value } = textarea;
            const selected = value.slice(s, e) || placeholder;
            textarea.setRangeText(before + selected + after, s, e, 'select');
            textarea.focus();
            changed();
        };
        const linePrefix = (prefix) => {
            const { selectionStart: s, selectionEnd: e, value } = textarea;
            const lineStart = value.lastIndexOf('\n', s - 1) + 1;
            const block = value.slice(lineStart, e || s);
            const prefixed = block.split('\n').map((line, i) => (prefix === '1. ' ? `${i + 1}. ` : prefix) + line).join('\n');
            textarea.setRangeText(prefixed, lineStart, Math.max(e, s), 'end');
            textarea.focus();
            changed();
        };
        const insertBlock = (text) => {
            const { selectionStart: s, value } = textarea;
            const before = s > 0 && value[s - 1] !== '\n' ? '\n\n' : '';
            textarea.setRangeText(`${before}${text}\n`, s, textarea.selectionEnd, 'end');
            textarea.focus();
            changed();
        };
        const actions = {
            bold: () => wrap('**'), italic: () => wrap('*'), strike: () => wrap('~~'), heading: () => linePrefix('## '),
            list: () => linePrefix('- '), ordered: () => linePrefix('1. '), quote: () => linePrefix('> '),
            link: () => wrap('[', '](https://)', 'texte du lien'),
            table: () => insertBlock('| Colonne 1 | Colonne 2 |\n| --- | --- |\n| Valeur | Valeur |'),
            code: () => wrap('```\n', '\n```', 'code'),
        };
        root.querySelectorAll('[data-md-action]').forEach((b) => b.addEventListener('click', () => actions[b.dataset.mdAction]?.()));
        textarea.addEventListener('keydown', (e) => {
            if (!(e.ctrlKey || e.metaKey)) return;
            const map = { b: 'bold', i: 'italic', k: 'link' };
            if (map[e.key]) { e.preventDefault(); actions[map[e.key]](); }
        });
        root.querySelector('[data-md-preview-open]')?.addEventListener('click', (e) => openMarkdownPreview(root, textarea, e.currentTarget));
    });
}

let previewDialog;
async function openMarkdownPreview(root, textarea, opener) {
    if (!previewDialog) {
        previewDialog = document.createElement('dialog');
        previewDialog.className = 'modal md-preview-dialog';
        previewDialog.setAttribute('aria-labelledby', 'md-preview-title');
        previewDialog.innerHTML = '<div class="modal-body"><div class="mb-3 flex items-center justify-between gap-2"><h2 id="md-preview-title" class="text-base"></h2><button type="button" class="btn btn-ghost btn-sm" data-close>Fermer</button></div><div class="prose-site max-h-[70vh] overflow-y-auto" data-md-render></div></div>';
        previewDialog.querySelector('[data-close]').addEventListener('click', () => previewDialog.close());
        previewDialog.addEventListener('click', (e) => { if (e.target === previewDialog) previewDialog.close(); });
        document.body.append(previewDialog);
    }
    const render = previewDialog.querySelector('[data-md-render]');
    previewDialog.querySelector('#md-preview-title').textContent = `Aperçu : ${root.dataset.label || 'description'}`;
    render.innerHTML = '<p class="meta">Chargement de l’aperçu…</p>';
    previewDialog.addEventListener('close', () => opener?.focus(), { once: true });
    previewDialog.showModal();
    try {
        const res = await fetch(root.dataset.previewUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
            body: JSON.stringify({ markdown: textarea.value }),
        });
        // HTML assaini par le serveur (liste blanche) : même rendu que sur le site public.
        render.innerHTML = res.ok ? ((await res.json()).html || '<p class="meta">Rien à afficher pour le moment.</p>') : '<p class="meta">Aperçu indisponible.</p>';
    } catch {
        render.innerHTML = '<p class="meta">Aperçu indisponible (connexion).</p>';
    }
}

/** QR code de configuration de l'authentification à deux facteurs (généré localement). */
function initQr() {
    fresh('[data-qr]', 'qr').forEach((canvas) => {
        QRCode.toCanvas(canvas, canvas.dataset.qr, { width: 208, margin: 1, color: { dark: '#10282e', light: '#ffffff' } });
    });
}

/** Champ vidéo : extrait l'identifiant d'une URL YouTube et affiche la miniature. */
function initYouTubeField() {
    const input = document.querySelector('[data-youtube-input]');
    if (!input || input.dataset.wxYoutube) return;
    input.dataset.wxYoutube = '1';
    const out = document.querySelector('[data-youtube-id]');
    const thumb = document.querySelector('[data-youtube-thumb]');
    thumb?.addEventListener('error', () => { thumb.hidden = true; });
    const extract = (v) => {
        v = v.trim();
        if (/^[A-Za-z0-9_-]{11}$/.test(v)) return v;
        const m = v.match(/(?:youtu\.be\/|[?&]v=|\/(?:embed|shorts|live|v)\/)([A-Za-z0-9_-]{11})/);
        return m ? m[1] : null;
    };
    const update = () => {
        const id = extract(input.value);
        out.textContent = id ? `Identifiant détecté : ${id}` : (input.value ? 'Aucun identifiant YouTube reconnu.' : '');
        if (thumb) { thumb.hidden = !id; if (id) thumb.src = `https://i.ytimg.com/vi/${id}/mqdefault.jpg`; }
    };
    input.addEventListener('input', update);
    update();
}

/** Compteurs de caractères (titres et descriptions SEO). */
function initCounters() {
    fresh('[data-count]', 'count').forEach((field) => {
        const out = document.getElementById(field.dataset.count);
        const max = parseInt(field.getAttribute('maxlength'), 10);
        const update = () => { out.textContent = `${field.value.length} / ${max}`; };
        field.addEventListener('input', update);
        update();
    });
}

function initFlash() {
    fresh('[data-flash]', 'flash').forEach((el) => {
        el.querySelector('[data-flash-close]')?.addEventListener('click', () => el.remove());
    });
}
