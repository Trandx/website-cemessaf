/**
 * Outils DOM partagés du back-office.
 *
 * Les pages peuvent être remplacées sans rechargement (navigation dynamique) :
 * chaque initialisation doit donc être idempotente. `once(el, 'cle')` renvoie
 * true la première fois seulement pour un élément donné.
 */
export const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

export function once(el, key) {
    const attr = `wx${key.charAt(0).toUpperCase()}${key.slice(1)}`;
    if (el.dataset[attr]) return false;
    el.dataset[attr] = '1';
    return true;
}

/** Éléments correspondant au sélecteur, non encore initialisés pour `key`. */
export function fresh(selector, key, root = document) {
    return [...root.querySelectorAll(selector)].filter((el) => once(el, key));
}

/**
 * Modifications non enregistrées : un formulaire marqué `data-dirty` déclenche
 * l'avertissement du navigateur avant de quitter la page (un seul gestionnaire global).
 */
export function markDirty(form) {
    if (form) form.dataset.dirty = '1';
}

export function markClean(form) {
    if (form) delete form.dataset.dirty;
}

export const hasDirtyForms = () => Boolean(document.querySelector('form[data-dirty]'));
