/**
 * Web-X — modules du back-office : splash, menus déroulants, envoi automatique,
 * listes répétables, diffusion sociale, personnalisation en direct, rendez-vous.
 */
import { csrf, fresh, once, markDirty } from './dom';

const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Splash de construction du logo Web-X : une fois par session, sortie garantie. */
export function initAdminSplash() {
    const splash = document.getElementById('wx-splash');
    if (!splash || document.documentElement.classList.contains('wx-splash-seen')) return;
    const started = performance.now();
    const minimum = reduceMotion() ? 300 : 1500;
    const hide = () => {
        splash.setAttribute('data-done', '');
        try { sessionStorage.setItem('wx-admin-splash', '1'); } catch { /* navigation privée */ }
        setTimeout(() => splash.remove(), 400);
    };
    const finish = () => setTimeout(hide, Math.max(0, minimum - (performance.now() - started)));
    if (document.readyState === 'complete') finish(); else window.addEventListener('load', finish, { once: true });
    setTimeout(hide, 3200); // filet de sécurité
}

/** Menus déroulants (notifications). */
export function initDropdowns() {
    fresh('[data-dropdown]', 'dropdown').forEach((root) => {
        const button = root.querySelector('[data-dropdown-button]');
        const menu = root.querySelector('[data-dropdown-menu]');
        const set = (open) => { menu.hidden = !open; button.setAttribute('aria-expanded', String(open)); };
        button.addEventListener('click', (e) => { e.stopPropagation(); set(menu.hidden); });
        document.addEventListener('click', (e) => { if (!root.contains(e.target)) set(false); });
        root.addEventListener('keydown', (e) => { if (e.key === 'Escape') { set(false); button.focus(); } });
    });
}

/** Filtres envoyés au changement ; envoi de fichier immédiat (logos). */
export function initAutosubmit() {
    fresh('select[data-autosubmit]', 'autosubmit').forEach((s) => s.addEventListener('change', () => s.form.requestSubmit()));
    fresh('form[data-autosubmit-file] input[type=file]', 'autosubmit').forEach((i) => i.addEventListener('change', () => {
        if (i.files?.length) i.form.requestSubmit();
    }));
}

/** Listes répétables (canaux de contact). */
export function initRepeaters() {
    fresh('[data-repeater]', 'repeater').forEach((root) => {
        const list = root.querySelector('[data-repeater-list]');
        const template = root.querySelector('[data-repeater-template]');
        let index = 1000;
        const bind = (item) => item.querySelector('[data-repeater-remove]')?.addEventListener('click', () => {
            const flag = item.querySelector('[data-repeater-remove-flag]');
            const id = item.querySelector('input[name$="[id]"]')?.value;
            if (id && flag) { flag.value = '1'; item.hidden = true; } else item.remove();
        });
        list.querySelectorAll('[data-repeater-item]').forEach(bind);
        root.querySelector('[data-repeater-add]')?.addEventListener('click', () => {
            const html = template.innerHTML.replaceAll('__INDEX__', String(index++));
            list.insertAdjacentHTML('beforeend', html);
            const item = list.lastElementChild;
            bind(item);
            item.querySelector('select, input:not([type=hidden])')?.focus();
        });
    });
}

/** Diffusion sociale d'un événement : texte personnalisé et aperçu adapté par plateforme. */
export function initSocial() {
    const root = document.querySelector('[data-social]');
    if (!root || !once(root, 'social')) return;
    root.querySelectorAll('[data-social-row]').forEach((row) => {
        const toggle = row.querySelector('[data-social-customize]');
        const panel = document.getElementById(toggle.getAttribute('aria-controls'));
        const preview = row.querySelector('[data-social-preview]');
        const count = row.querySelector('[data-social-count]');
        const message = row.querySelector('[data-social-message]');
        const refresh = async () => {
            if (!root.dataset.previewUrl || !preview) return;
            preview.textContent = 'Calcul de l’aperçu…';
            try {
                const res = await fetch(root.dataset.previewUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ integration: Number(row.dataset.socialRow), message: message.value }),
                });
                if (!res.ok) throw new Error();
                const data = await res.json();
                preview.textContent = data.text;
                count.textContent = `${data.length} / ${data.max}`;
                count.classList.toggle('text-danger', data.length > data.max);
            } catch {
                preview.textContent = 'Aperçu indisponible. Enregistrez l’événement puis réessayez.';
            }
        };
        toggle.addEventListener('click', () => {
            const open = panel.hidden;
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
            if (open) refresh();
        });
        row.querySelector('[data-social-refresh]')?.addEventListener('click', refresh);
        if (message.value.trim()) { panel.hidden = false; toggle.setAttribute('aria-expanded', 'true'); }
    });
}

/** Personnalisation : synchronisation des couleurs et aperçu en direct dans l'iframe (même origine). */
export function initCustomization() {
    const form = document.querySelector('[data-theme-form]');
    const frame = document.querySelector('[data-preview-frame]');
    if (!form || !once(form, 'theme')) return;
    let vars = {};
    let dark = {};
    let previewScheme = 'light';
    let timer;
    // Aperçu : variables claires, puis surcharges sombres si l'aperçu est en mode sombre.
    const send = () => frame?.contentWindow?.postMessage({ type: 'webx-theme', vars, dark: previewScheme === 'dark' ? dark : null }, window.location.origin);
    const renderWarnings = (warnings) => {
        const box = form.querySelector('[data-contrast-warnings]');
        box.replaceChildren(...warnings.map((w) => {
            const p = document.createElement('p');
            p.className = 'alert alert-warning mt-1 text-xs';
            p.textContent = `⚠ ${w}`;
            return p;
        }));
    };
    const update = () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            const tokens = Object.fromEntries([...form.querySelectorAll('[data-token]')].map((el) => [el.name, el.value]));
            try {
                const res = await fetch(form.dataset.variablesUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ tokens }),
                });
                if (!res.ok) return;
                const data = await res.json();
                vars = data.vars;
                dark = data.dark || {};
                renderWarnings(data.warnings);
                send();
            } catch { /* aperçu non mis à jour */ }
        }, 180);
    };
    form.querySelectorAll('[data-color-picker]').forEach((picker) => {
        const text = form.querySelector(`[data-color-text="${picker.dataset.colorPicker}"]`);
        picker.addEventListener('input', () => { text.value = picker.value; update(); });
        text.addEventListener('input', () => {
            if (/^#[0-9a-f]{6}$/i.test(text.value)) { picker.value = text.value; update(); }
        });
    });
    form.querySelectorAll('select[data-token]').forEach((s) => s.addEventListener('change', update));
    const onReady = (e) => {
        if (!form.isConnected) { window.removeEventListener('message', onReady); return; }
        if (e.origin === window.location.origin && e.data?.type === 'webx-theme-ready' && Object.keys(vars).length) send();
    };
    window.addEventListener('message', onReady);
    document.querySelectorAll('[data-preview-scheme]').forEach((btn, _, all) => btn.addEventListener('click', () => {
        all.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
        previewScheme = btn.dataset.previewScheme;
        if (Object.keys(vars).length) send(); else update();
    }));
    // Palette sombre : masquée en mode « Clair » (toujours envoyée avec le formulaire).
    const scheme = form.querySelector('[data-scheme-select]');
    const darkPalette = form.querySelector('[data-dark-palette]');
    const syncScheme = () => { if (scheme && darkPalette) darkPalette.hidden = scheme.value === 'light'; };
    scheme?.addEventListener('change', syncScheme);
    syncScheme();
    document.querySelectorAll('[data-preview-width]').forEach((btn, _, all) => btn.addEventListener('click', () => {
        all.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
        frame.style.maxWidth = btn.dataset.previewWidth;
    }));
    // Changements non enregistrés : attribut data-dirty-guard du formulaire (gestionnaire global).
}

/** Rendez-vous (admin) : champs de date visibles seulement quand ils servent. */
export function initAppointmentForm() {
    const form = document.querySelector('[data-appointment-form]');
    if (!form || !once(form, 'appointment')) return;
    const dates = form.querySelector('[data-date-fields]');
    const sync = () => {
        const value = form.querySelector('[data-status-option]:checked')?.value;
        dates.hidden = !['confirmed', 'rescheduled'].includes(value);
    };
    form.querySelectorAll('[data-status-option]').forEach((r) => r.addEventListener('change', sync));
    sync();
}

/**
 * Listes ordonnables (page d'accueil) : glisser-déposer à la souris ou au doigt,
 * flèches au clavier sur la poignée, boutons Monter / Descendre. L'ordre est
 * reporté dans les champs cachés et annoncé aux lecteurs d'écran.
 */
export function initSortable() {
    fresh('[data-sortable]', 'sortable').forEach((list) => {
        const status = list.closest('form')?.querySelector('[data-sortable-status]');
        const items = () => [...list.querySelectorAll(':scope > [data-sortable-item]')];
        const dirty = () => markDirty(list.closest('form'));
        const renumber = (moved) => {
            items().forEach((item, i) => {
                const mine = (sel) => [...item.querySelectorAll(sel)].find((el) => el.closest('[data-sortable-item]') === item);
                mine('[data-sortable-order]').value = String(i + 1);
                const pos = mine('[data-sortable-position]');
                if (pos) pos.textContent = String(i + 1);
                mine('[data-sortable-up]').disabled = i === 0;
                mine('[data-sortable-down]').disabled = i === items().length - 1;
            });
            if (moved && status) {
                status.textContent = `${moved.dataset.label} : position ${items().indexOf(moved) + 1} sur ${items().length}.`;
            }
        };
        const move = (item, delta) => {
            const all = items();
            const target = all[all.indexOf(item) + delta];
            if (!target) return;
            delta < 0 ? target.before(item) : target.after(item);
            dirty();
            renumber(item);
        };

        // Listes imbriquées (menus) : chaque liste ne gère que ses éléments directs.
        const own = (el) => { const item = el?.closest('[data-sortable-item]'); return item && item.parentElement === list ? item : null; };
        list.addEventListener('click', (e) => {
            const item = own(e.target);
            if (!item || e.target.closest('[data-sortable]') !== list) return;
            if (e.target.closest('[data-sortable-up]')) { move(item, -1); (item.querySelector('[data-sortable-up]:not(:disabled)') ?? item.querySelector('[data-sortable-handle]')).focus(); }
            if (e.target.closest('[data-sortable-down]')) { move(item, 1); (item.querySelector('[data-sortable-down]:not(:disabled)') ?? item.querySelector('[data-sortable-handle]')).focus(); }
        });
        list.addEventListener('keydown', (e) => {
            const handle = e.target.closest('[data-sortable-handle]');
            if (!handle || !['ArrowUp', 'ArrowDown'].includes(e.key) || handle.closest('[data-sortable]') !== list) return;
            e.preventDefault();
            e.stopPropagation();
            move(handle.closest('[data-sortable-item]'), e.key === 'ArrowUp' ? -1 : 1);
            handle.focus();
        });

        // Glisser-déposer (souris) depuis la poignée.
        // La carte n'est déplaçable que pendant l'appui sur la poignée (les champs restent sélectionnables).
        let dragged = null;
        list.addEventListener('mousedown', (e) => {
            const handle = e.target.closest('[data-sortable-handle]');
            if (handle && handle.closest('[data-sortable]') === list) handle.closest('[data-sortable-item]').draggable = true;
        });
        document.addEventListener('mouseup', () => items().forEach((i) => { if (i !== dragged) i.draggable = false; }));
        list.addEventListener('dragstart', (e) => {
            const item = own(e.target);
            if (!item || !item.draggable) return;
            e.stopPropagation();
            dragged = item;
            dragged.classList.add('is-dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', dragged.id);
            e.dataTransfer.setDragImage(dragged, 24, 20);
        });
        list.addEventListener('dragover', (e) => {
            if (!dragged) return;
            e.preventDefault();
            let over = e.target.closest('[data-sortable-item]');
            while (over && over.parentElement !== list) over = over.parentElement.closest('[data-sortable-item]');
            if (!over || over === dragged) return;
            const rect = over.getBoundingClientRect();
            e.clientY < rect.top + rect.height / 2 ? over.before(dragged) : over.after(dragged);
        });
        list.addEventListener('drop', (e) => { if (dragged) e.preventDefault(); });
        list.addEventListener('dragend', () => {
            if (!dragged) return;
            dragged.classList.remove('is-dragging');
            dragged.draggable = false;
            dirty();
            renumber(dragged);
            dragged = null;
        });

        // Glisser au doigt (les écrans tactiles n'émettent pas d'événements drag).
        list.addEventListener('pointerdown', (e) => {
            const handle = e.target.closest('[data-sortable-handle]');
            if (!handle || e.pointerType === 'mouse' || handle.closest('[data-sortable]') !== list) return;
            const item = handle.closest('[data-sortable-item]');
            handle.setPointerCapture(e.pointerId);
            item.classList.add('is-dragging');
            const onMove = (ev) => {
                let over = document.elementFromPoint(ev.clientX, ev.clientY)?.closest('[data-sortable-item]');
                while (over && over.parentElement !== list) over = over.parentElement.closest('[data-sortable-item]');
                if (!over || over === item) return;
                const rect = over.getBoundingClientRect();
                ev.clientY < rect.top + rect.height / 2 ? over.before(item) : over.after(item);
            };
            const onUp = () => {
                handle.removeEventListener('pointermove', onMove);
                item.classList.remove('is-dragging');
                dirty();
                renumber(item);
            };
            handle.addEventListener('pointermove', onMove);
            handle.addEventListener('pointerup', onUp, { once: true });
            handle.addEventListener('pointercancel', onUp, { once: true });
        });

        // Visibilité : l'icône reflète immédiatement l'état.
        list.addEventListener('change', (e) => {
            dirty();
            const toggle = e.target.closest('[data-visibility-toggle]');
            if (!toggle) return;
            const icon = toggle.closest('[data-sortable-item]').querySelector('[data-visibility-icon]');
            icon.classList.toggle('bg-primary-soft', toggle.checked);
            icon.classList.toggle('text-primary', toggle.checked);
            icon.classList.toggle('bg-muted', !toggle.checked);
            icon.classList.toggle('text-subtle', !toggle.checked);
        });
        list.addEventListener('input', dirty);

        renumber();
    });
}

/**
 * Médiathèque : page complète et sélecteur dans les formulaires. Le code Vue.js
 * est chargé à la demande (import dynamique), jamais sur les autres pages.
 */
export function initMediaLibrary() {
    const root = document.querySelector('[data-media-library]');
    if (root && !root.dataset.mounted) {
        root.dataset.mounted = '1';
        // L'application est gardée sur l'élément pour être démontée lors d'une navigation dynamique.
        import('../media/mount.js').then(({ mountLibrary }) => { root.wxApp = mountLibrary(root); });
    }
}

let pickerBound = false;
export function initMediaPickers() {
    if (pickerBound) return;
    pickerBound = true;
    document.addEventListener('click', (e) => {
        const remove = e.target.closest('[data-remove-row]');
        if (remove) remove.closest('li')?.remove();
    });
    document.addEventListener('click', async (e) => {
        const trigger = e.target.closest('[data-media-pick]');
        if (!trigger) return;
        e.preventDefault();
        const { openPicker } = await import('../media/mount.js');
        const mode = trigger.dataset.mediaPick;
        const files = await openPicker({ multiple: ['gallery', 'resources'].includes(mode), kind: trigger.dataset.kind ?? (mode === 'file' ? '' : 'image') });
        if (!files?.length) return;

        if (mode === 'image') {
            // Champ image d'un contenu : référence au fichier de la médiathèque (aucune copie).
            const box = trigger.closest('[data-preview-box]');
            const file = files[0];
            box.querySelector('[data-media-input]').value = String(file.id);
            const img = box.querySelector('img');
            img.src = file.preview;
            img.hidden = false;
            box.querySelector('[data-preview-empty]')?.setAttribute('hidden', '');
            box.querySelector('input[type=file]').value = '';
            const remove = box.querySelector('input[name^="remove_"]');
            if (remove) remove.checked = false;
            const label = box.querySelector('[data-media-label]');
            if (label) { label.textContent = `Médiathèque : ${file.name}`; label.hidden = false; }
        } else if (mode === 'gallery') {
            const list = trigger.closest('[data-gallery-picks]').querySelector('[data-gallery-list]');
            files.forEach((file) => {
                if (list.querySelector(`input[value="${file.id}"]`)) return;
                const li = document.createElement('li');
                li.className = 'relative overflow-hidden rounded-md border border-line';
                const img = document.createElement('img');
                img.src = file.thumb;
                img.alt = '';
                img.className = 'aspect-[4/3] w-full object-cover';
                const input = document.createElement('input');
                Object.assign(input, { type: 'hidden', name: 'gallery_library[]', value: String(file.id) });
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-ghost btn-icon btn-sm absolute right-0.5 top-0.5 bg-page/90';
                remove.setAttribute('aria-label', `Retirer ${file.name}`);
                remove.textContent = '×';
                remove.addEventListener('click', () => li.remove());
                li.append(img, input, remove);
                list.append(li);
            });
        } else if (mode === 'resources') {
            const list = trigger.closest('[data-resources]').querySelector('[data-resource-list]');
            files.forEach((file) => {
                if (list.querySelector(`input[value="${file.id}"]`)) return;
                const li = document.createElement('li');
                li.className = 'flex items-center gap-2 rounded-md border border-line px-2 py-1 text-sm';
                const name = document.createElement('span');
                name.className = 'min-w-0 flex-1 truncate';
                name.textContent = file.name;
                const input = document.createElement('input');
                Object.assign(input, { type: 'hidden', name: 'brand_resources[]', value: String(file.id) });
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-ghost btn-icon btn-sm';
                remove.dataset.removeRow = '';
                remove.setAttribute('aria-label', `Retirer ${file.name}`);
                remove.textContent = '×';
                li.append(name, input, remove);
                list.append(li);
            });
        } else if (mode === 'markdown') {
            const textarea = trigger.closest('[data-markdown]').querySelector('textarea');
            const snippet = files.map((f) => (f.kind === 'image' ? `![${f.alt || f.name}](${f.stable_url}?taille=lg)` : `[${f.name}](${f.stable_url})`)).join('\n\n');
            const { selectionStart: s, selectionEnd: end, value } = textarea;
            textarea.setRangeText(`${s > 0 && value[s - 1] !== '\n' ? '\n\n' : ''}${snippet}\n`, s, end, 'end');
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
            textarea.focus();
        }
        trigger.dispatchEvent(new CustomEvent('media:picked', { bubbles: true, detail: files }));
    });
}

/** Éditeur de menus : n'affiche que le champ de destination du type choisi. */
export function initMenuEditor() {
    document.querySelectorAll('[data-menu-fields]:not([data-ready])').forEach((box) => {
        box.dataset.ready = '1';
        const type = box.querySelector('[data-menu-type]');
        const sync = () => box.querySelectorAll('[data-menu-target]').forEach((el) => { el.hidden = el.dataset.menuTarget !== type.value; });
        type.addEventListener('change', sync);
        sync();
    });
}

/**
 * Champs conditionnels : [data-show-if="nom:valeur1,valeur2"] n'est visible (et ses champs
 * envoyés) que si le champ « nom » a l'une de ces valeurs. Les champs masqués sont désactivés.
 */
export function initConditionalFields() {
    fresh('form:has([data-show-if])', 'conditional').forEach((form) => {
        const sync = () => {
            form.querySelectorAll('[data-show-if]').forEach((box) => {
                const [name, values] = box.dataset.showIf.split(':');
                const fields = form.querySelectorAll(`[name="${CSS.escape(name)}"]`);
                // Champ de contrôle actif : coché (radio) et hors d'un bloc masqué. Les blocs sont
                // traités dans l'ordre du document : un bloc parent est donc à jour avant ses enfants.
                const field = [...fields].find((f) => (f.type === 'radio' || f.type === 'checkbox' ? f.checked : true) && !f.closest('[data-show-if][hidden]'));
                const visible = values.split(',').includes(field?.value ?? '') && !box.parentElement.closest('[data-show-if][hidden]');
                box.hidden = !visible;
            });
            // Un champ est désactivé s'il se trouve dans un bloc masqué (même imbriqué).
            form.querySelectorAll('input, select, textarea, button').forEach((el) => {
                if (el.closest('[data-show-if]')) el.disabled = Boolean(el.closest('[data-show-if][hidden]'));
            });
        };
        form.addEventListener('change', sync);
        sync();
    });
}

const STEP_ICONS = { ok: ['✓', 'text-success'], warn: ['!', 'text-warning'], fail: ['✕', 'text-danger'] };
const CATEGORIES = { configuration: 'Configuration', reseau: 'Réseau', identifiants: 'Identifiants', iam: 'Permissions IAM', bucket: 'Bucket', exposition: 'Exposition publique' };

/** Affiche un diagnostic de stockage (étapes classées) dans [data-diagnostic]. */
function renderDiagnostic(box, result) {
    if (!box || !result?.steps) return;
    box.hidden = false;
    box.querySelector('[data-diagnostic-summary]').textContent = result.message || '';
    const list = box.querySelector('[data-diagnostic-steps]');
    list.replaceChildren(...result.steps.map((step) => {
        const li = document.createElement('li');
        li.className = 'flex gap-2 px-3 py-1.5';
        li.dataset.status = step.status;
        const mark = document.createElement('span');
        const [symbol, cls] = STEP_ICONS[step.status] || STEP_ICONS.warn;
        mark.className = `mt-0.5 w-4 shrink-0 text-center font-bold ${cls}`;
        mark.textContent = symbol;
        mark.setAttribute('aria-label', { ok: 'Réussi', warn: 'Avertissement', fail: 'Échec' }[step.status]);
        const body = document.createElement('span');
        body.className = 'min-w-0 flex-1';
        const title = document.createElement('span');
        title.className = 'font-semibold text-strong';
        title.textContent = `${step.label} `;
        const cat = document.createElement('span');
        cat.className = 'badge';
        cat.textContent = CATEGORIES[step.category] || step.category;
        const msg = document.createElement('span');
        msg.className = 'block text-xs text-subtle';
        msg.textContent = step.message;
        body.append(title, cat, msg);
        li.append(mark, body);
        return li;
    }));
    box.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}

/**
 * Stockage : « Tester la configuration » (valeurs du formulaire, rien n'est enregistré),
 * diagnostic d'un espace enregistré, et affichage du diagnostic quand un enregistrement est refusé.
 */
export function initStorageTest() {
    fresh('[data-storage-form]', 'storageForm').forEach((form) => {
        const box = form.querySelector('[data-diagnostic]');
        form.querySelector('[data-storage-run]')?.addEventListener('click', async (e) => {
            const button = e.currentTarget;
            const body = new FormData(form);
            body.delete('_method');
            button.disabled = true;
            button.classList.add('is-loading');
            try {
                const res = await fetch(form.dataset.testUrl, { method: 'POST', body, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await res.json().catch(() => ({}));
                if (data.steps) renderDiagnostic(box, data);
                else if (data.errors) form.dispatchEvent(new CustomEvent('wx:validation', { detail: data, bubbles: true }));
            } finally {
                button.disabled = false;
                button.classList.remove('is-loading');
            }
        });
        form.addEventListener('wx:ajax-error', (e) => { if (e.detail?.diagnostic) renderDiagnostic(box, e.detail.diagnostic); });
    });

    fresh('[data-storage-test]', 'storageTest').forEach((button) => button.addEventListener('click', async () => {
        const scope = button.closest('tr, section, form');
        const out = scope?.querySelector('[data-storage-test-result]');
        button.disabled = true;
        button.classList.add('is-loading');
        if (out) out.textContent = 'Diagnostic en cours…';
        try {
            const res = await fetch(button.dataset.url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json().catch(() => ({}));
            if (out) {
                const badge = document.createElement('span');
                badge.className = `badge ${data.ok ? 'badge-success' : 'badge-danger'}`;
                badge.textContent = data.ok ? 'OK' : 'Échec';
                const text = document.createElement('span');
                text.className = 'ml-1';
                const warnings = (data.steps || []).filter((s) => s.status === 'warn').map((s) => s.message);
                text.textContent = [data.message || 'Réponse inattendue du serveur.', ...warnings].join(' ');
                out.replaceChildren(badge, text);
            }
        } catch {
            if (out) out.textContent = 'Serveur injoignable : réessayez.';
        } finally {
            button.disabled = false;
            button.classList.remove('is-loading');
        }
    }));
}
