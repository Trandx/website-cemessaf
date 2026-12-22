/**
 * Web-X — modules du back-office : splash, menus déroulants, envoi automatique,
 * listes répétables, diffusion sociale, personnalisation en direct, rendez-vous.
 */
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;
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
    document.querySelectorAll('[data-dropdown]').forEach((root) => {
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
    document.querySelectorAll('select[data-autosubmit]').forEach((s) => s.addEventListener('change', () => s.form.requestSubmit()));
    document.querySelectorAll('form[data-autosubmit-file] input[type=file]').forEach((i) => i.addEventListener('change', () => {
        if (i.files?.length) i.form.requestSubmit();
    }));
}

/** Listes répétables (canaux de contact). */
export function initRepeaters() {
    document.querySelectorAll('[data-repeater]').forEach((root) => {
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
    if (!root) return;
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
    if (!form) return;
    let vars = {};
    let timer;
    const send = () => frame?.contentWindow?.postMessage({ type: 'webx-theme', vars }, window.location.origin);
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
    window.addEventListener('message', (e) => {
        if (e.origin === window.location.origin && e.data?.type === 'webx-theme-ready' && Object.keys(vars).length) send();
    });
    document.querySelectorAll('[data-preview-width]').forEach((btn, _, all) => btn.addEventListener('click', () => {
        all.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
        frame.style.maxWidth = btn.dataset.previewWidth;
    }));
    // Changements non enregistrés : avertissement avant de quitter.
    let dirty = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('change', () => { dirty = true; });
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });
}

/** Rendez-vous (admin) : champs de date visibles seulement quand ils servent. */
export function initAppointmentForm() {
    const form = document.querySelector('[data-appointment-form]');
    if (!form) return;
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
    document.querySelectorAll('[data-sortable]').forEach((list) => {
        const status = list.closest('form')?.querySelector('[data-sortable-status]');
        const items = () => [...list.querySelectorAll(':scope > [data-sortable-item]')];
        let dirty = false;
        const renumber = (moved) => {
            items().forEach((item, i) => {
                item.querySelector('[data-sortable-order]').value = String(i + 1);
                item.querySelector('[data-sortable-position]').textContent = String(i + 1);
                item.querySelector('[data-sortable-up]').disabled = i === 0;
                item.querySelector('[data-sortable-down]').disabled = i === items().length - 1;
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
            dirty = true;
            renumber(item);
        };

        list.addEventListener('click', (e) => {
            const item = e.target.closest('[data-sortable-item]');
            if (!item) return;
            if (e.target.closest('[data-sortable-up]')) { move(item, -1); item.querySelector('[data-sortable-up]:not(:disabled)')?.focus() ?? item.querySelector('[data-sortable-handle]').focus(); }
            if (e.target.closest('[data-sortable-down]')) { move(item, 1); item.querySelector('[data-sortable-down]:not(:disabled)')?.focus() ?? item.querySelector('[data-sortable-handle]').focus(); }
        });
        list.addEventListener('keydown', (e) => {
            const handle = e.target.closest('[data-sortable-handle]');
            if (!handle || !['ArrowUp', 'ArrowDown'].includes(e.key)) return;
            e.preventDefault();
            move(handle.closest('[data-sortable-item]'), e.key === 'ArrowUp' ? -1 : 1);
            handle.focus();
        });

        // Glisser-déposer (souris) depuis la poignée.
        // La carte n'est déplaçable que pendant l'appui sur la poignée (les champs restent sélectionnables).
        let dragged = null;
        list.addEventListener('mousedown', (e) => {
            const handle = e.target.closest('[data-sortable-handle]');
            if (handle) handle.closest('[data-sortable-item]').draggable = true;
        });
        document.addEventListener('mouseup', () => items().forEach((i) => { if (i !== dragged) i.draggable = false; }));
        list.addEventListener('dragstart', (e) => {
            const item = e.target.closest?.('[data-sortable-item]');
            if (!item || !item.draggable) return;
            dragged = item;
            dragged.classList.add('is-dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', dragged.id);
            e.dataTransfer.setDragImage(dragged, 24, 20);
        });
        list.addEventListener('dragover', (e) => {
            if (!dragged) return;
            e.preventDefault();
            const over = e.target.closest('[data-sortable-item]');
            if (!over || over === dragged) return;
            const rect = over.getBoundingClientRect();
            e.clientY < rect.top + rect.height / 2 ? over.before(dragged) : over.after(dragged);
        });
        list.addEventListener('drop', (e) => { if (dragged) e.preventDefault(); });
        list.addEventListener('dragend', () => {
            if (!dragged) return;
            dragged.classList.remove('is-dragging');
            dragged.draggable = false;
            dirty = true;
            renumber(dragged);
            dragged = null;
        });

        // Glisser au doigt (les écrans tactiles n'émettent pas d'événements drag).
        list.addEventListener('pointerdown', (e) => {
            const handle = e.target.closest('[data-sortable-handle]');
            if (!handle || e.pointerType === 'mouse') return;
            const item = handle.closest('[data-sortable-item]');
            handle.setPointerCapture(e.pointerId);
            item.classList.add('is-dragging');
            const onMove = (ev) => {
                const over = document.elementFromPoint(ev.clientX, ev.clientY)?.closest('[data-sortable-item]');
                if (!over || over === item || over.parentElement !== list) return;
                const rect = over.getBoundingClientRect();
                ev.clientY < rect.top + rect.height / 2 ? over.before(item) : over.after(item);
            };
            const onUp = () => {
                handle.removeEventListener('pointermove', onMove);
                item.classList.remove('is-dragging');
                dirty = true;
                renumber(item);
            };
            handle.addEventListener('pointermove', onMove);
            handle.addEventListener('pointerup', onUp, { once: true });
            handle.addEventListener('pointercancel', onUp, { once: true });
        });

        // Visibilité : l'icône reflète immédiatement l'état.
        list.addEventListener('change', (e) => {
            dirty = true;
            const toggle = e.target.closest('[data-visibility-toggle]');
            if (!toggle) return;
            const icon = toggle.closest('[data-sortable-item]').querySelector('[data-visibility-icon]');
            icon.classList.toggle('bg-primary-soft', toggle.checked);
            icon.classList.toggle('text-primary', toggle.checked);
            icon.classList.toggle('bg-muted', !toggle.checked);
            icon.classList.toggle('text-subtle', !toggle.checked);
        });
        list.addEventListener('input', () => { dirty = true; });
        list.closest('form')?.addEventListener('submit', () => { dirty = false; });
        window.addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });

        renumber();
    });
}
