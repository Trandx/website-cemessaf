/**
 * Web-X — scripts du back-office.
 */
import QRCode from 'qrcode';
import { initAdminSplash, initDropdowns, initAutosubmit, initRepeaters, initSocial, initCustomization, initAppointmentForm, initSortable } from './admin/webx';

initAdminSplash();

const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

ready(() => {
    initSidebar();
    initConfirm();
    initImagePreview();
    initMarkdown();
    initQr();
    initYouTubeField();
    initCounters();
    initFlash();
    initDropdowns();
    initAutosubmit();
    initRepeaters();
    initSocial();
    initCustomization();
    initAppointmentForm();
    initSortable();
    // Miniatures YouTube indisponibles : on laisse apparaître le fond neutre.
    document.querySelectorAll('img[data-yt-thumb]').forEach((img) => {
        img.addEventListener('error', () => img.remove());
        if (img.complete && img.naturalWidth === 0) img.remove();
    });
});

/** Barre latérale repliable sur mobile. */
function initSidebar() {
    const sidebar = document.getElementById('admin-sidebar');
    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => btn.addEventListener('click', () => {
        const open = sidebar.toggleAttribute('data-open');
        btn.setAttribute('aria-expanded', String(open));
    }));
}

/** Confirmation des actions sensibles via une boîte de dialogue accessible (pas d'alerte navigateur). */
function initConfirm() {
    const dialog = document.getElementById('confirm-dialog');
    if (!dialog) return;
    let pending = null;
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form.matches('[data-confirm]') || form.dataset.confirmed) return;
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
    document.querySelectorAll('input[type=file][data-preview]').forEach((input) => {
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

/** Barre d'outils Markdown et aperçu rendu par le serveur (même moteur que le site public). */
function initMarkdown() {
    document.querySelectorAll('[data-markdown]').forEach((root) => {
        const textarea = root.querySelector('textarea');
        const preview = root.querySelector('[data-md-preview]');
        const tabs = root.querySelectorAll('[data-md-tab]');

        const wrap = (before, after = before, placeholder = 'texte') => {
            const { selectionStart: s, selectionEnd: e, value } = textarea;
            const selected = value.slice(s, e) || placeholder;
            textarea.setRangeText(before + selected + after, s, e, 'select');
            textarea.focus();
        };
        const linePrefix = (prefix) => {
            const { selectionStart: s, value } = textarea;
            const lineStart = value.lastIndexOf('\n', s - 1) + 1;
            textarea.setRangeText(prefix, lineStart, lineStart, 'end');
            textarea.focus();
        };
        const actions = {
            bold: () => wrap('**'), italic: () => wrap('*'), heading: () => linePrefix('## '),
            list: () => linePrefix('- '), ordered: () => linePrefix('1. '), quote: () => linePrefix('> '),
            link: () => wrap('[', '](https://)', 'texte du lien'),
        };
        root.querySelectorAll('[data-md-action]').forEach((b) => b.addEventListener('click', () => actions[b.dataset.mdAction]?.()));

        tabs.forEach((tab) => tab.addEventListener('click', async () => {
            const showPreview = tab.dataset.mdTab === 'preview';
            tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
            textarea.hidden = showPreview;
            preview.hidden = !showPreview;
            if (!showPreview) return;
            preview.innerHTML = '<p class="meta">Chargement de l’aperçu…</p>';
            const res = await fetch(root.dataset.previewUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                body: JSON.stringify({ markdown: textarea.value }),
            });
            preview.innerHTML = res.ok ? (await res.json()).html || '<p class="meta">Rien à afficher.</p>' : '<p class="meta">Aperçu indisponible.</p>';
        }));
    });
}

/** QR code de configuration de l'authentification à deux facteurs (généré localement). */
function initQr() {
    document.querySelectorAll('[data-qr]').forEach((canvas) => {
        QRCode.toCanvas(canvas, canvas.dataset.qr, { width: 208, margin: 1, color: { dark: '#10282e', light: '#ffffff' } });
    });
}

/** Champ vidéo : extrait l'identifiant d'une URL YouTube et affiche la miniature. */
function initYouTubeField() {
    const input = document.querySelector('[data-youtube-input]');
    if (!input) return;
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
    document.querySelectorAll('[data-count]').forEach((field) => {
        const out = document.getElementById(field.dataset.count);
        const max = parseInt(field.getAttribute('maxlength'), 10);
        const update = () => { out.textContent = `${field.value.length} / ${max}`; };
        field.addEventListener('input', update);
        update();
    });
}

function initFlash() {
    document.querySelectorAll('[data-flash]').forEach((el) => {
        el.querySelector('[data-flash-close]')?.addEventListener('click', () => el.remove());
    });
}
