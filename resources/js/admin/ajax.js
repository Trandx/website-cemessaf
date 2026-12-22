/**
 * Web-X — navigation et formulaires dynamiques du back-office (amélioration progressive).
 *
 * Sans JavaScript, tout fonctionne en formulaires et liens classiques ; avec :
 *  - formulaires POST/PUT/DELETE envoyés en arrière-plan : indicateur de chargement,
 *    double envoi bloqué, erreurs affichées sous les champs sans recharger (saisie conservée),
 *    message de confirmation immédiat ;
 *  - liens internes, filtres, recherche et pagination : seul le contenu de la page est
 *    remplacé (historique du navigateur conservé) ;
 *  - après un enregistrement, la zone de contenu est rafraîchie depuis le serveur, qui reste
 *    la seule source de vérité (aucun rendu dupliqué côté client).
 *
 * Exclusions : attribut data-no-ajax sur un lien ou un formulaire, target="_blank",
 * téléchargements, liens hors de /admin. En cas d'échec réseau ou de réponse inattendue,
 * on revient à la navigation classique.
 */
import { csrf, markClean, markDirty, hasDirtyForms } from './dom';

const ADMIN = /^\/admin(\/|$)/;
const HEADERS = { 'X-Requested-With': 'XMLHttpRequest', 'X-Webx-Ajax': '1' };
const FLASH_KEY = 'wx-flash';
let reinit = () => {};
let navController = null;

export function initAjax(onPageChange) {
    // Erreurs renvoyées par un appel JSON hors envoi de formulaire (ex. test de stockage).
    document.addEventListener('wx:validation', (e) => showErrors(e.target, e.detail.errors || {}, e.detail.message));
    reinit = onPageChange;
    if (!document.getElementById('contenu') || !window.fetch || !window.DOMParser) return;
    ensureChrome();
    showStoredFlash();

    document.addEventListener('submit', onSubmit);
    document.addEventListener('click', onClick);
    window.addEventListener('popstate', () => navigate(location.href, { push: false }));
    history.replaceState({ wx: true }, '', location.href);

    // Modifications non enregistrées : un seul gestionnaire pour toute l'administration.
    document.addEventListener('input', (e) => markDirty(e.target.closest?.('form[data-dirty-guard]')));
    document.addEventListener('change', (e) => markDirty(e.target.closest?.('form[data-dirty-guard]')));
    window.addEventListener('beforeunload', (e) => { if (hasDirtyForms()) e.preventDefault(); });
}

/* ------------------------------------------------------------------ */
/* Formulaires                                                          */
/* ------------------------------------------------------------------ */

function onSubmit(e) {
    const form = e.target;
    if (e.defaultPrevented || !(form instanceof HTMLFormElement) || !eligibleForm(form)) {
        if (form instanceof HTMLFormElement) markClean(form);
        return;
    }
    e.preventDefault();
    const method = (form.getAttribute('method') || 'get').toLowerCase();
    if (method === 'get') {
        const url = new URL(form.action || location.href, location.href);
        url.search = new URLSearchParams(new FormData(form, e.submitter)).toString();
        navigate(url.href);
        return;
    }
    send(form, e.submitter);
}

function eligibleForm(form) {
    if (form.hasAttribute('data-no-ajax') || form.target === '_blank') return false;
    const url = new URL(form.action || location.href, location.href);
    return url.origin === location.origin && ADMIN.test(url.pathname) && !form.closest('[data-no-ajax]');
}

async function send(form, submitter) {
    if (form.dataset.busy) return; // double envoi bloqué
    form.dataset.busy = '1';
    form.setAttribute('aria-busy', 'true');
    // form.elements inclut les boutons associés par l'attribut form="…"
    const buttons = [...form.elements].filter((el) => el.matches('button:not([type=button]), input[type=submit]'));
    buttons.forEach((b) => { b.dataset.wasDisabled = b.disabled ? '1' : ''; b.disabled = true; });
    submitter?.classList.add('is-loading');
    progress(true);

    try {
        const res = await fetch(form.action || location.href, {
            method: 'POST', // _method (PUT/DELETE) est transmis dans le formulaire
            body: new FormData(form, submitter),
            headers: { ...HEADERS, Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
            credentials: 'same-origin',
        });
        const data = res.headers.get('content-type')?.includes('application/json') ? await res.json() : null;

        if (res.status === 422 && data) {
            showErrors(form, data.errors || {}, data.message);
            form.dispatchEvent(new CustomEvent('wx:ajax-error', { detail: data, bubbles: true }));
            return;
        }
        clearErrors(form);
        if (!res.ok || !data) {
            if (res.status === 419) toast('Votre session a expiré : rechargez la page, puis recommencez.', 'error');
            else if (res.status === 403) toast(data?.message && data.message !== 'This action is unauthorized.' ? data.message : 'Action non autorisée pour votre compte.', 'error');
            else if (res.status === 429) toast(data?.message || 'Trop de tentatives : patientez un instant.', 'error');
            else if (!data) { fallbackSubmit(form, submitter); return; }
            else toast(data.message || 'Une erreur est survenue. Réessayez.', 'error');
            return;
        }

        markClean(form);
        const target = data.redirect ? new URL(data.redirect, location.href) : new URL(location.href);
        const samePage = target.pathname === location.pathname && target.search === location.search;
        if (samePage) {
            await navigate(location.href, { push: false, keepScroll: true, focusMain: false });
        } else {
            await navigate(target.href);
        }
        if (data.message) toast(data.message, data.level || 'success');
        if (target.hash) document.getElementById(target.hash.slice(1))?.scrollIntoView({ block: 'center' });
    } catch (err) {
        if (err?.name === 'AbortError') return;
        fallbackSubmit(form, submitter);
    } finally {
        delete form.dataset.busy;
        delete form.dataset.confirmed;
        form.removeAttribute('aria-busy');
        buttons.forEach((b) => { if (b.isConnected) b.disabled = b.dataset.wasDisabled === '1'; });
        submitter?.classList.remove('is-loading');
        progress(false);
    }
}

/** Réponse inattendue ou réseau indisponible : envoi classique du formulaire. */
function fallbackSubmit(form, submitter) {
    form.setAttribute('data-no-ajax', '');
    form.dataset.confirmed = '1';
    if (submitter?.name) {
        const hidden = Object.assign(document.createElement('input'), { type: 'hidden', name: submitter.name, value: submitter.value });
        form.append(hidden);
    }
    HTMLFormElement.prototype.submit.call(form);
}

/** Noms Laravel (items.3.label) → noms HTML (items[3][label]). */
const fieldName = (key) => key.split('.').map((part, i) => (i ? `[${part}]` : part)).join('');

function findField(form, key) {
    const name = fieldName(key);
    const candidates = [name, `${name}[]`, key];
    for (const n of candidates) {
        const el = form.querySelector(`[name="${CSS.escape(n)}"]:not([type=hidden])`) || form.querySelector(`[name="${CSS.escape(n)}"]`);
        if (el) return el;
    }
    // Liste (champ.0) : le premier élément du tableau
    const base = key.replace(/\.\d+$/, '');
    return base !== key ? form.querySelector(`[name="${CSS.escape(fieldName(base))}[]"]`) : null;
}

function clearErrors(form) {
    form.querySelectorAll('[data-ajax-error]').forEach((el) => el.remove());
    form.querySelectorAll('[aria-invalid="true"]').forEach((el) => el.removeAttribute('aria-invalid'));
    form.querySelector('[data-ajax-summary]')?.remove();
    // Erreurs rendues par le serveur lors d'un envoi classique précédent
    form.querySelectorAll('.field-error').forEach((el) => { el.hidden = true; });
}

function showErrors(form, errors, message) {
    clearErrors(form);
    let first = null;
    const orphans = [];
    Object.entries(errors).forEach(([key, messages]) => {
        const field = findField(form, key);
        const text = Array.isArray(messages) ? messages[0] : String(messages);
        if (!field) { orphans.push(text); return; }
        field.setAttribute('aria-invalid', 'true');
        const p = document.createElement('p');
        p.className = 'field-error';
        p.dataset.ajaxError = '';
        p.id = `${field.id || field.name.replace(/\W+/g, '-')}-error`;
        p.textContent = text;
        field.setAttribute('aria-describedby', p.id);
        // Dans le bloc du champ, après son aide (case à cocher : après son libellé).
        const label = field.closest('label');
        (label ? label.parentElement : field.parentElement).append(p);
        // Réglages repliés (menus) : on ouvre le panneau concerné
        field.closest('details')?.setAttribute('open', '');
        first ??= field;
    });
    const count = Object.keys(errors).length;
    if (count === 1 && !orphans.length && first) {
        first.focus?.({ preventScroll: true });
        first.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        return; // une seule erreur, affichée sous son champ : pas de récapitulatif redondant
    }
    const summary = document.createElement('div');
    summary.className = 'alert alert-danger mb-3 text-sm';
    summary.setAttribute('role', 'alert');
    summary.dataset.ajaxSummary = '';
    summary.textContent = orphans.length ? orphans.join(' ') : (message && count <= 1 ? message : `Le formulaire contient ${count > 1 ? `${count} erreurs` : 'une erreur'}. Corrigez les champs signalés.`);
    form.prepend(summary);
    (first ?? summary).focus?.({ preventScroll: true });
    (first ?? summary).scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}

/* ------------------------------------------------------------------ */
/* Navigation                                                          */
/* ------------------------------------------------------------------ */

function onClick(e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const link = e.target.closest('a[href]');
    if (!link || link.target || link.hasAttribute('download') || link.closest('[data-no-ajax]') || link.hasAttribute('data-no-ajax')) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !ADMIN.test(url.pathname)) return;
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return; // ancre locale
    e.preventDefault();
    navigate(url.href);
}

/**
 * Charge une page de l'administration et remplace la barre latérale, le fil d'Ariane et le
 * contenu. Toute page qui n'a pas la mise en page de l'administration est ouverte normalement.
 */
export async function navigate(href, { push = true, keepScroll = false, focusMain = true } = {}) {
    if (push && hasDirtyForms()) { location.assign(href); return; } // laisse le navigateur avertir
    navController?.abort();
    navController = new AbortController();
    const main = document.getElementById('contenu');
    main.setAttribute('aria-busy', 'true');
    progress(true);
    try {
        const res = await fetch(href, { headers: { ...HEADERS, Accept: 'text/html' }, signal: navController.signal, credentials: 'same-origin' });
        const finalUrl = res.url || href;
        // Fichier à télécharger, erreur ou page hors administration : navigation classique.
        if (!res.ok || !res.headers.get('content-type')?.includes('text/html')) { navController.abort(); location.assign(finalUrl); return; }
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const next = doc.getElementById('contenu');
        if (!next || !doc.getElementById('admin-sidebar')) { location.assign(finalUrl); return; }

        teardown(main);
        const y = window.scrollY;
        swap('#admin-sidebar nav', doc);
        swap('[data-breadcrumbs]', doc);
        main.replaceChildren(...[...next.childNodes].map((n) => document.importNode(n, true)));
        document.title = doc.title;
        if (push) history.pushState({ wx: true }, '', finalUrl);
        else if (finalUrl !== location.href) history.replaceState({ wx: true }, '', finalUrl);

        reinit(main);
        document.getElementById('admin-sidebar')?.removeAttribute('data-open');
        window.scrollTo(0, keepScroll ? y : 0);
        if (focusMain) {
            main.focus({ preventScroll: true });
            announce(doc.title.replace(/ \| Web-X$/, ''));
        }
    } catch (err) {
        if (err?.name !== 'AbortError') location.assign(href);
    } finally {
        main.removeAttribute('aria-busy');
        progress(false);
    }
}

function swap(selector, doc) {
    const current = document.querySelector(selector);
    const incoming = doc.querySelector(selector);
    if (current && incoming) current.replaceWith(document.importNode(incoming, true));
    else if (current && !incoming) current.replaceChildren();
}

/** Démonte les îlots Vue de la page quittée (médiathèque). */
function teardown(root) {
    root.querySelectorAll('[data-media-library]').forEach((el) => el.wxApp?.unmount?.());
}

/* ------------------------------------------------------------------ */
/* Retours visuels : barre de progression, messages, annonces           */
/* ------------------------------------------------------------------ */

let progressTimer;
function ensureChrome() {
    if (!document.getElementById('wx-progress')) {
        const bar = document.createElement('div');
        bar.id = 'wx-progress';
        bar.className = 'wx-progress';
        bar.setAttribute('aria-hidden', 'true');
        document.body.append(bar);
    }
    if (!document.getElementById('wx-toasts')) {
        const box = document.createElement('div');
        box.id = 'wx-toasts';
        box.className = 'wx-toasts';
        document.body.append(box);
    }
    if (!document.getElementById('wx-announcer')) {
        const live = document.createElement('p');
        live.id = 'wx-announcer';
        live.className = 'sr-only';
        live.setAttribute('aria-live', 'polite');
        document.body.append(live);
    }
}

function progress(on) {
    const bar = document.getElementById('wx-progress');
    if (!bar) return;
    clearTimeout(progressTimer);
    if (on) progressTimer = setTimeout(() => bar.setAttribute('data-active', ''), 120); // pas de clignotement
    else { bar.removeAttribute('data-active'); }
}

function announce(text) {
    const live = document.getElementById('wx-announcer');
    if (!live) return;
    live.textContent = '';
    setTimeout(() => { live.textContent = text; }, 50);
}

const LEVELS = { success: ['alert-success', 'circle-check'], error: ['alert-danger', 'circle-alert'], warning: ['alert-warning', 'triangle-alert'], info: ['alert-info', 'info'] };

export function toast(message, level = 'success') {
    ensureChrome();
    const box = document.getElementById('wx-toasts');
    const item = document.createElement('div');
    const [cls] = LEVELS[level] || LEVELS.info;
    item.className = `alert ${cls} wx-toast`;
    item.setAttribute('role', level === 'error' ? 'alert' : 'status');
    const text = document.createElement('span');
    text.className = 'flex-1';
    text.textContent = message;
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'opacity-70 hover:opacity-100';
    close.setAttribute('aria-label', 'Masquer');
    close.textContent = '×';
    close.addEventListener('click', () => item.remove());
    item.append(text, close);
    box.append(item);
    setTimeout(() => item.remove(), level === 'error' ? 9000 : 5000);
}

/** Message à afficher après une navigation classique (repli). */
function showStoredFlash() {
    try {
        const stored = sessionStorage.getItem(FLASH_KEY);
        if (!stored) return;
        sessionStorage.removeItem(FLASH_KEY);
        const { message, level } = JSON.parse(stored);
        toast(message, level);
    } catch { /* stockage indisponible */ }
}
