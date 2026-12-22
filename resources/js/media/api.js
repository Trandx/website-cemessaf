/**
 * Client de l'API de la médiathèque (Laravel reste la source de vérité :
 * validation, droits et règles métier sont côté serveur).
 */
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export class ApiError extends Error {
    constructor(message, status, errors = {}, payload = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
        this.payload = payload;
    }
}

export async function api(url, { method = 'GET', body, params } = {}) {
    const target = new URL(url, window.location.origin);
    Object.entries(params ?? {}).forEach(([k, v]) => { if (v !== null && v !== undefined && v !== '') target.searchParams.set(k, v); });
    const res = await fetch(target, {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest', ...(body ? { 'Content-Type': 'application/json' } : {}) },
        body: body ? JSON.stringify(body) : undefined,
    });
    let data = {};
    try { data = await res.json(); } catch { /* réponse vide */ }
    if (!res.ok) {
        const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        throw new ApiError(first || data.message || `Erreur ${res.status}`, res.status, data.errors ?? {}, data);
    }
    return data;
}

/** Envoi d'un fichier avec suivi de progression (XMLHttpRequest : fetch ne la fournit pas). */
export function upload(url, file, fields = {}, onProgress = () => {}) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        const form = new FormData();
        form.append('file', file);
        Object.entries(fields).forEach(([k, v]) => { if (v !== null && v !== undefined && v !== '') form.append(k, v); });
        xhr.open('POST', url);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-CSRF-TOKEN', csrf());
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.upload.addEventListener('progress', (e) => { if (e.lengthComputable) onProgress(Math.round((e.loaded / e.total) * 100)); });
        xhr.addEventListener('load', () => {
            let data = {};
            try { data = JSON.parse(xhr.responseText); } catch { /* vide */ }
            if (xhr.status >= 200 && xhr.status < 300) resolve(data);
            else {
                const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                reject(new ApiError(first || data.message || (xhr.status === 413 ? 'Fichier trop volumineux pour le serveur.' : `Erreur ${xhr.status}`), xhr.status, data.errors ?? {}));
            }
        });
        xhr.addEventListener('error', () => reject(new ApiError('Connexion interrompue pendant l’envoi.', 0)));
        xhr.send(form);
    });
}
