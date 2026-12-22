<script setup>
/**
 * Médiathèque Web-X (îlot Vue.js).
 * - mode « page » : gestion complète (dossiers, envoi, métadonnées, déplacement, suppression) ;
 * - mode « picker » : sélection d'un ou plusieurs fichiers réutilisables dans un formulaire.
 * Toutes les opérations passent par l'API Laravel (droits et validation côté serveur).
 */
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import Icon from './Icon.vue';
import { api, upload } from './api.js';

const props = defineProps({
    config: { type: Object, required: true },
    mode: { type: String, default: 'page' },
    multiple: { type: Boolean, default: false },
    kind: { type: String, default: '' },
});
const emit = defineEmits(['pick', 'cancel']);

const picker = computed(() => props.mode === 'picker');
const can = computed(() => props.config.canManage);

const folders = ref([]);
const totals = reactive({ all: 0, unfiled: 0 });
const filters = reactive({ folder: '', q: '', kind: props.kind, disk: '', sort: 'recent' });
const files = ref([]);
const meta = reactive({ current_page: 1, last_page: 1, total: 0 });
const loading = ref(false);
const selection = ref(new Map());
const active = ref(null);
const activeDraft = reactive({ name: '', alt: '', folder_id: '' });
const uploads = ref([]);
const status = ref('');
const error = ref('');
const dropping = ref(false);
const view = ref(localStorageGet('wx-media-view', 'grid'));
const newFolder = reactive({ open: false, name: '', parent: '' });
const moveTarget = ref('');
const fileInput = ref(null);
const searchInput = ref(null);

function localStorageGet(key, fallback) {
    try { return localStorage.getItem(key) ?? fallback; } catch { return fallback; }
}
watch(view, (v) => { try { localStorage.setItem('wx-media-view', v); } catch { /* stockage indisponible */ } });

/** Dossiers ordonnés hiérarchiquement, avec profondeur pour l'indentation. */
const folderTree = computed(() => {
    const byParent = new Map();
    folders.value.forEach((f) => byParent.set(f.parent_id ?? 0, [...(byParent.get(f.parent_id ?? 0) ?? []), f]));
    const out = [];
    const walk = (parent, depth) => (byParent.get(parent) ?? []).forEach((f) => { out.push({ ...f, depth }); walk(f.id, depth + 1); });
    walk(0, 0);
    return out;
});
const currentFolderName = computed(() => {
    if (filters.folder === 'none') return 'Sans dossier';
    return folders.value.find((f) => String(f.id) === String(filters.folder))?.name ?? 'Tous les fichiers';
});

function announce(message) {
    status.value = '';
    nextTick(() => { status.value = message; });
}

async function loadFolders() {
    const data = await api(props.config.endpoints.folders);
    folders.value = data.data;
    totals.all = data.total;
    totals.unfiled = data.unfiled;
}

async function loadFiles(append = false) {
    loading.value = true;
    error.value = '';
    try {
        const data = await api(props.config.endpoints.files, {
            params: { ...filters, page: append ? meta.current_page + 1 : 1, reusable: picker.value ? 1 : '' },
        });
        files.value = append ? [...files.value, ...data.data] : data.data;
        Object.assign(meta, data.meta);
        if (!append) announce(`${data.meta.total} fichier(s).`);
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}

let searchTimer;
watch(() => filters.q, () => { clearTimeout(searchTimer); searchTimer = setTimeout(() => loadFiles(), 250); });
watch(() => [filters.folder, filters.kind, filters.disk, filters.sort], () => loadFiles());

function isSelected(file) { return selection.value.has(file.id); }
function toggle(file) {
    if (picker.value && !file.reusable) return;
    const next = new Map(selection.value);
    if (next.has(file.id)) next.delete(file.id);
    else {
        if (picker.value && !props.multiple) next.clear();
        next.set(file.id, file);
    }
    selection.value = next;
}
function clearSelection() { selection.value = new Map(); }

async function open(file) {
    if (picker.value) { toggle(file); return; }
    active.value = file;
    Object.assign(activeDraft, { name: file.name, alt: file.alt ?? '', folder_id: file.folder_id ?? '' });
    try {
        const data = await api(`${props.config.endpoints.files}/${file.id}`);
        active.value = data.data;
    } catch (e) { error.value = e.message; }
}

async function saveActive() {
    try {
        const data = await api(`${props.config.endpoints.files}/${active.value.id}`, {
            method: 'PATCH',
            body: { name: activeDraft.name, alt: activeDraft.alt || null, folder_id: activeDraft.folder_id || null },
        });
        active.value = data.data;
        files.value = files.value.map((f) => (f.id === data.data.id ? data.data : f));
        announce(data.message);
        loadFolders();
    } catch (e) { error.value = e.message; }
}

async function removeFile(file) {
    if (!window.confirm(`Supprimer définitivement « ${file.name} » ?`)) return;
    try {
        const data = await api(`${props.config.endpoints.files}/${file.id}`, { method: 'DELETE' });
        files.value = files.value.filter((f) => f.id !== file.id);
        meta.total -= 1;
        if (active.value?.id === file.id) active.value = null;
        selection.value.delete(file.id);
        announce(data.message);
        loadFolders();
    } catch (e) {
        error.value = e.payload?.usages?.length ? `${e.message} (${e.payload.usages.join(', ')})` : e.message;
    }
}

async function removeSelected() {
    const list = [...selection.value.values()];
    if (!list.length || !window.confirm(`Supprimer ${list.length} fichier(s) ? Les fichiers encore utilisés seront conservés.`)) return;
    const kept = [];
    for (const file of list) {
        try {
            await api(`${props.config.endpoints.files}/${file.id}`, { method: 'DELETE' });
            files.value = files.value.filter((f) => f.id !== file.id);
        } catch (e) { kept.push(file.name); }
    }
    clearSelection();
    announce(`${list.length - kept.length} fichier(s) supprimé(s).`);
    if (kept.length) error.value = `Conservés car encore utilisés : ${kept.join(', ')}.`;
    loadFolders();
}

async function moveSelected() {
    const ids = [...selection.value.keys()];
    if (!ids.length) return;
    try {
        const data = await api(props.config.endpoints.move, { method: 'POST', body: { ids, folder_id: moveTarget.value || null } });
        announce(data.message);
        clearSelection();
        await Promise.all([loadFolders(), loadFiles()]);
    } catch (e) { error.value = e.message; }
}

async function createFolder() {
    if (!newFolder.name.trim()) return;
    try {
        const data = await api(props.config.endpoints.folder, { method: 'POST', body: { name: newFolder.name.trim(), parent_id: newFolder.parent || null } });
        Object.assign(newFolder, { open: false, name: '', parent: '' });
        announce(data.message);
        await loadFolders();
        filters.folder = String(data.data.id);
    } catch (e) { error.value = e.message; }
}

async function renameFolder(folder) {
    const name = window.prompt('Nouveau nom du dossier', folder.name);
    if (!name || name === folder.name) return;
    try {
        const data = await api(`${props.config.endpoints.folder}/${folder.id}`, { method: 'PATCH', body: { name } });
        announce(data.message);
        loadFolders();
    } catch (e) { error.value = e.message; }
}

async function deleteFolder(folder) {
    if (!window.confirm(`Supprimer le dossier « ${folder.name} » ? Ses fichiers seront déplacés dans le dossier parent.`)) return;
    try {
        const data = await api(`${props.config.endpoints.folder}/${folder.id}`, { method: 'DELETE' });
        announce(data.message);
        if (String(filters.folder) === String(folder.id)) filters.folder = '';
        await Promise.all([loadFolders(), loadFiles()]);
    } catch (e) { error.value = e.message; }
}

async function sync() {
    try {
        const data = await api(props.config.endpoints.sync, { method: 'POST' });
        announce(data.message);
        await Promise.all([loadFolders(), loadFiles()]);
    } catch (e) { error.value = e.message; }
}

function addFiles(list) {
    const items = [...list].map((file) => reactive({ file, name: file.name, progress: 0, state: 'waiting', error: '' }));
    uploads.value = [...items, ...uploads.value].slice(0, 50);
    let index = 0;
    const worker = async () => {
        while (index < items.length) {
            const item = items[index++];
            if (item.file.size > props.config.maxUploadKb * 1024) {
                Object.assign(item, { state: 'error', error: `Trop volumineux (maximum ${Math.round(props.config.maxUploadKb / 1024)} Mo).` });
                continue;
            }
            item.state = 'uploading';
            try {
                const folder = /^\d+$/.test(String(filters.folder)) ? filters.folder : '';
                const data = await upload(props.config.endpoints.upload, item.file, { folder_id: folder }, (p) => { item.progress = p; });
                Object.assign(item, { state: 'done', progress: 100 });
                files.value = [data.data, ...files.value.filter((f) => f.id !== data.data.id)];
                meta.total += 1;
                if (picker.value) toggle(data.data);
            } catch (e) {
                Object.assign(item, { state: 'error', error: e.message });
            }
        }
    };
    Promise.all([worker(), worker()]).then(() => {
        const ok = items.filter((i) => i.state === 'done').length;
        announce(`${ok} fichier(s) envoyé(s)${ok < items.length ? `, ${items.length - ok} en erreur` : ''}.`);
        loadFolders();
    });
}
function onDrop(e) {
    dropping.value = false;
    if (can.value && e.dataTransfer?.files?.length) addFiles(e.dataTransfer.files);
}

async function copy(text) {
    try { await navigator.clipboard.writeText(text); announce('Adresse copiée.'); } catch { window.prompt('Adresse du fichier', text); }
}

function confirmPick() {
    emit('pick', [...selection.value.values()]);
}

const kindIcon = (f) => ({ image: 'image', video: 'film', document: 'file-text' })[f.kind] ?? 'file';

onMounted(async () => {
    await Promise.all([loadFolders(), loadFiles()]);
    if (picker.value) searchInput.value?.focus();
});
</script>

<template>
    <div class="wx-media flex min-h-0 flex-col gap-2" @dragover.prevent="dropping = can" @dragleave.self="dropping = false" @drop.prevent="onDrop">
        <p class="sr-only" role="status" aria-live="polite">{{ status }}</p>

        <!-- Barre d'outils -->
        <div class="flex flex-wrap items-center gap-1.5">
            <label class="relative min-w-48 flex-1">
                <span class="sr-only">Rechercher un fichier</span>
                <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-subtle"><Icon name="search" /></span>
                <input ref="searchInput" v-model="filters.q" type="search" class="field !pl-8" placeholder="Rechercher par nom ou texte alternatif">
            </label>
            <label class="sr-only" for="wx-media-kind">Type</label>
            <select id="wx-media-kind" v-model="filters.kind" class="field w-auto" :disabled="!!props.kind">
                <option value="">Tous les types</option>
                <option value="image">Images</option>
                <option value="video">Vidéos</option>
                <option value="file">Autres fichiers</option>
            </select>
            <template v-if="!picker && config.disks.length > 1">
                <label class="sr-only" for="wx-media-disk">Stockage</label>
                <select id="wx-media-disk" v-model="filters.disk" class="field w-auto">
                    <option value="">Tous les stockages</option>
                    <option v-for="d in config.disks" :key="d.value" :value="d.value">{{ d.label }}</option>
                </select>
            </template>
            <label class="sr-only" for="wx-media-sort">Tri</label>
            <select id="wx-media-sort" v-model="filters.sort" class="field w-auto">
                <option value="recent">Plus récents</option>
                <option value="name">Nom</option>
                <option value="size">Taille</option>
            </select>
            <div class="flex" role="group" aria-label="Affichage">
                <button type="button" class="btn btn-ghost btn-icon btn-sm" :aria-pressed="view === 'grid'" title="Grille" @click="view = 'grid'"><Icon name="grid-2x2" /><span class="sr-only">Grille</span></button>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" :aria-pressed="view === 'list'" title="Liste" @click="view = 'list'"><Icon name="list" /><span class="sr-only">Liste</span></button>
            </div>
            <template v-if="can">
                <input ref="fileInput" type="file" multiple class="sr-only" :accept="config.accept" @change="addFiles($event.target.files); $event.target.value = ''">
                <button type="button" class="btn btn-primary btn-sm" @click="fileInput.click()"><Icon name="upload" /> Envoyer des fichiers</button>
            </template>
        </div>

        <p v-if="error" class="alert alert-danger text-sm" role="alert"><Icon name="circle-alert" /> <span>{{ error }}</span>
            <button type="button" class="btn btn-ghost btn-icon btn-sm ml-auto" title="Fermer" @click="error = ''"><Icon name="x" /><span class="sr-only">Fermer</span></button></p>

        <!-- File d'envoi -->
        <ul v-if="uploads.length" class="card divide-y divide-line text-xs" aria-label="Envois">
            <li v-for="(u, i) in uploads.slice(0, 6)" :key="i" class="flex items-center gap-2 px-2.5 py-1.5">
                <Icon :name="u.state === 'done' ? 'check' : u.state === 'error' ? 'circle-alert' : 'loader-circle'" :spin="u.state === 'uploading'" :class="{ 'text-success': u.state === 'done', 'text-danger': u.state === 'error' }" />
                <span class="min-w-0 flex-1 truncate">{{ u.name }}</span>
                <span v-if="u.state === 'error'" class="text-danger">{{ u.error }}</span>
                <span v-else class="w-24"><span class="block h-1.5 overflow-hidden rounded-pill bg-sunken"><span class="block h-full bg-primary transition-[width]" :style="{ width: `${u.progress}%` }" /></span></span>
            </li>
            <li v-if="uploads.length > 6" class="px-2.5 py-1 text-subtle">… et {{ uploads.length - 6 }} autre(s)</li>
        </ul>

        <div class="grid min-h-0 flex-1 grid-cols-1 gap-2" :class="picker ? 'md:grid-cols-[12rem_minmax(0,1fr)]' : (active ? 'lg:grid-cols-[13rem_minmax(0,1fr)_18rem]' : 'lg:grid-cols-[13rem_minmax(0,1fr)]')">
            <!-- Dossiers -->
            <nav class="card flex min-h-0 flex-col overflow-hidden text-sm" aria-label="Dossiers">
                <div class="card-header !py-1.5"><span class="card-title"><Icon name="folders" /> Dossiers</span>
                    <button v-if="can" type="button" class="btn btn-ghost btn-icon btn-sm" title="Nouveau dossier" @click="newFolder.open = !newFolder.open; newFolder.parent = /^\d+$/.test(filters.folder) ? filters.folder : ''"><Icon name="folder-plus" /><span class="sr-only">Nouveau dossier</span></button></div>
                <form v-if="newFolder.open" class="flex gap-1 border-b border-line p-1.5" @submit.prevent="createFolder">
                    <label class="sr-only" for="wx-new-folder">Nom du nouveau dossier</label>
                    <input id="wx-new-folder" v-model="newFolder.name" class="field" maxlength="120" placeholder="Nom du dossier" autofocus>
                    <button class="btn btn-primary btn-icon btn-sm" title="Créer"><Icon name="check" /><span class="sr-only">Créer</span></button>
                </form>
                <ul class="min-h-0 flex-1 overflow-y-auto p-1">
                    <li><button type="button" class="wx-folder" :aria-current="filters.folder === '' ? 'true' : null" @click="filters.folder = ''"><Icon name="inbox" /> <span class="flex-1">Tous les fichiers</span><span class="meta">{{ totals.all }}</span></button></li>
                    <li><button type="button" class="wx-folder" :aria-current="filters.folder === 'none' ? 'true' : null" @click="filters.folder = 'none'"><Icon name="folder" /> <span class="flex-1">Sans dossier</span><span class="meta">{{ totals.unfiled }}</span></button></li>
                    <li v-for="f in folderTree" :key="f.id" class="group flex items-center">
                        <button type="button" class="wx-folder min-w-0 flex-1" :style="{ paddingLeft: `${0.5 + f.depth * 0.75}rem` }" :aria-current="String(filters.folder) === String(f.id) ? 'true' : null" @click="filters.folder = String(f.id)">
                            <Icon :name="String(filters.folder) === String(f.id) ? 'folder-open' : 'folder'" /> <span class="min-w-0 flex-1 truncate">{{ f.name }}</span><span class="meta">{{ f.count }}</span>
                        </button>
                        <span v-if="can && !picker" class="hidden shrink-0 group-hover:flex group-focus-within:flex">
                            <button type="button" class="btn btn-ghost btn-icon btn-sm" title="Renommer" @click="renameFolder(f)"><Icon name="pencil" /><span class="sr-only">Renommer {{ f.name }}</span></button>
                            <button type="button" class="btn btn-ghost btn-icon btn-sm text-danger" title="Supprimer" @click="deleteFolder(f)"><Icon name="trash-2" /><span class="sr-only">Supprimer {{ f.name }}</span></button>
                        </span>
                    </li>
                </ul>
                <button v-if="can && !picker" type="button" class="btn btn-ghost btn-sm m-1" title="Indexer les fichiers déjà présents sur le stockage" @click="sync"><Icon name="refresh-cw" /> Synchroniser</button>
            </nav>

            <!-- Fichiers -->
            <section class="card relative flex min-h-[20rem] flex-col overflow-hidden" :aria-label="`Fichiers : ${currentFolderName}`" :aria-busy="loading">
                <div v-if="!picker && selection.size" class="flex flex-wrap items-center gap-1.5 border-b border-line bg-primary-soft/40 px-2.5 py-1.5 text-sm">
                    <strong>{{ selection.size }} sélectionné(s)</strong>
                    <label class="sr-only" for="wx-move">Déplacer vers</label>
                    <select id="wx-move" v-model="moveTarget" class="field ml-auto w-auto">
                        <option value="">Sans dossier</option>
                        <option v-for="f in folderTree" :key="f.id" :value="f.id">{{ '— '.repeat(f.depth) }}{{ f.name }}</option>
                    </select>
                    <button type="button" class="btn btn-secondary btn-sm" @click="moveSelected"><Icon name="move" /> Déplacer</button>
                    <button type="button" class="btn btn-ghost btn-sm text-danger" @click="removeSelected"><Icon name="trash-2" /> Supprimer</button>
                    <button type="button" class="btn btn-ghost btn-sm" @click="clearSelection">Annuler</button>
                </div>

                <div v-if="dropping" class="pointer-events-none absolute inset-0 z-10 grid place-items-center border-2 border-dashed border-primary bg-primary-soft/70 text-sm font-semibold text-primary">
                    <span class="flex items-center gap-2"><Icon name="upload" /> Déposez les fichiers pour les envoyer dans « {{ currentFolderName }} »</span>
                </div>

                <div v-if="!files.length && !loading" class="grid flex-1 place-items-center p-6 text-center text-sm text-subtle">
                    <div><Icon name="image" class="mx-auto mb-2 [--icon-size:1.5rem]" />
                        <p>{{ filters.q ? 'Aucun fichier ne correspond à la recherche.' : 'Aucun fichier ici.' }}</p>
                        <p v-if="can" class="mt-1">Glissez des fichiers dans cette zone ou utilisez « Envoyer des fichiers ».</p></div>
                </div>

                <ul v-else-if="view === 'grid'" class="grid grid-cols-2 gap-2 overflow-y-auto p-2 sm:grid-cols-3 xl:grid-cols-5" role="list">
                    <li v-for="f in files" :key="f.id" class="relative">
                        <button type="button" class="wx-tile" :class="{ 'is-selected': isSelected(f), 'is-active': active?.id === f.id, 'opacity-50': picker && !f.reusable }"
                            :aria-pressed="picker ? isSelected(f) : null" :disabled="picker && !f.reusable"
                            :title="picker && !f.reusable ? `Fichier sur ${f.disk_label} : non réutilisable tant qu’il n’est pas migré sur le disque des médias` : f.name"
                            @click="open(f)" @dblclick="picker && f.reusable && (toggle(f), !props.multiple && confirmPick())">
                            <span class="grid aspect-[4/3] place-items-center overflow-hidden bg-sunken">
                                <img v-if="f.thumb" :src="f.thumb" :alt="f.alt || ''" loading="lazy" decoding="async" class="h-full w-full object-cover">
                                <Icon v-else :name="kindIcon(f)" class="text-subtle [--icon-size:1.5rem]" />
                            </span>
                            <span class="block truncate px-1.5 pt-1 text-left text-xs font-semibold text-strong">{{ f.name }}</span>
                            <span class="block truncate px-1.5 pb-1 text-left text-[0.6875rem] text-subtle">{{ f.size_human }}<template v-if="f.width"> · {{ f.width }}×{{ f.height }}</template></span>
                        </button>
                        <label v-if="!picker && can" class="absolute left-1 top-1 grid size-6 place-items-center rounded-md bg-page/90 shadow-sm">
                            <input type="checkbox" class="checkbox" :checked="isSelected(f)" :aria-label="`Sélectionner ${f.name}`" @change="toggle(f)">
                        </label>
                        <span v-if="picker && isSelected(f)" class="absolute right-1 top-1 grid size-6 place-items-center rounded-full bg-primary text-on-primary"><Icon name="check" /></span>
                    </li>
                </ul>

                <table v-else class="table">
                    <thead><tr><th v-if="!picker && can" class="w-8"><span class="sr-only">Sélection</span></th><th>Nom</th><th>Type</th><th>Taille</th><th>Ajouté</th></tr></thead>
                    <tbody>
                        <tr v-for="f in files" :key="f.id" :class="{ 'bg-primary-soft/40': isSelected(f) || active?.id === f.id }">
                            <td v-if="!picker && can"><input type="checkbox" class="checkbox" :checked="isSelected(f)" :aria-label="`Sélectionner ${f.name}`" @change="toggle(f)"></td>
                            <td><button type="button" class="flex items-center gap-2 text-left font-semibold text-strong disabled:opacity-50" :disabled="picker && !f.reusable" @click="open(f)">
                                <img v-if="f.thumb" :src="f.thumb" alt="" class="size-8 rounded object-cover"><Icon v-else :name="kindIcon(f)" /> {{ f.name }}</button></td>
                            <td class="text-xs">{{ f.mime_type }}</td>
                            <td class="text-xs tabular-nums">{{ f.size_human }}</td>
                            <td class="text-xs text-subtle">{{ f.created_human }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="mt-auto flex items-center justify-between border-t border-line px-2.5 py-1.5 text-xs text-subtle">
                    <span>{{ files.length }} sur {{ meta.total }} fichier(s) · {{ currentFolderName }}</span>
                    <span v-if="loading" class="flex items-center gap-1"><Icon name="loader-circle" spin /> Chargement…</span>
                    <button v-else-if="meta.current_page < meta.last_page" type="button" class="btn btn-ghost btn-sm" @click="loadFiles(true)">Afficher plus</button>
                </div>
            </section>

            <!-- Détails -->
            <aside v-if="active && !picker" class="card flex min-h-0 flex-col overflow-y-auto text-sm" aria-label="Détails du fichier">
                <div class="card-header !py-1.5"><span class="card-title truncate">Détails</span>
                    <button type="button" class="btn btn-ghost btn-icon btn-sm" title="Fermer" @click="active = null"><Icon name="x" /><span class="sr-only">Fermer les détails</span></button></div>
                <div class="space-y-2.5 p-2.5">
                    <a v-if="active.url" :href="active.url" target="_blank" rel="noopener" class="block overflow-hidden rounded-md bg-sunken">
                        <img v-if="active.kind === 'image'" :src="active.preview" :alt="active.alt || ''" class="w-full object-contain">
                        <span v-else class="grid aspect-video place-items-center text-subtle"><Icon :name="kindIcon(active)" class="[--icon-size:2rem]" /></span>
                    </a>
                    <form class="space-y-2" @submit.prevent="saveActive">
                        <div><label class="field-label" for="wx-d-name">Nom</label><input id="wx-d-name" v-model="activeDraft.name" class="field" maxlength="180" :disabled="!can" required></div>
                        <div v-if="active.kind === 'image'"><label class="field-label" for="wx-d-alt">Texte alternatif</label>
                            <input id="wx-d-alt" v-model="activeDraft.alt" class="field" maxlength="255" :disabled="!can" placeholder="Décrit l’image pour les lecteurs d’écran">
                            <p class="field-hint">Proposé par défaut quand l’image est réutilisée.</p></div>
                        <div><label class="field-label" for="wx-d-folder">Dossier</label>
                            <select id="wx-d-folder" v-model="activeDraft.folder_id" class="field" :disabled="!can"><option value="">Sans dossier</option>
                                <option v-for="f in folderTree" :key="f.id" :value="f.id">{{ '— '.repeat(f.depth) }}{{ f.name }}</option></select></div>
                        <button v-if="can" class="btn btn-primary btn-sm w-full"><Icon name="check" /> Enregistrer</button>
                    </form>
                    <dl class="space-y-1 text-xs">
                        <div><dt class="meta">Type</dt><dd>{{ active.mime_type }}<template v-if="active.width"> · {{ active.width }}×{{ active.height }} px</template></dd></div>
                        <div><dt class="meta">Taille</dt><dd>{{ active.size_human }}</dd></div>
                        <div><dt class="meta">Ajouté</dt><dd>{{ active.created_human }}<template v-if="active.uploaded_by"> par {{ active.uploaded_by }}</template></dd></div>
                        <div><dt class="meta">Fichier d’origine</dt><dd class="break-all">{{ active.original_name || '—' }}</dd></div>
                        <div><dt class="meta">Emplacement</dt><dd class="break-all font-mono text-[0.6875rem]">{{ active.location }}</dd></div>
                        <div v-if="active.usages"><dt class="meta">Utilisé par</dt><dd>{{ active.usages.length ? active.usages.join(', ') : 'Aucun contenu' }}</dd></div>
                    </dl>
                    <div class="flex flex-wrap gap-1">
                        <button v-if="active.stable_url" type="button" class="btn btn-secondary btn-sm" @click="copy(active.stable_url)"><Icon name="link" /> Copier l’adresse</button>
                        <a v-if="active.url" :href="active.url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><Icon name="external-link" /> Ouvrir</a>
                        <button v-if="can" type="button" class="btn btn-ghost btn-sm text-danger" @click="removeFile(active)"><Icon name="trash-2" /> Supprimer</button>
                    </div>
                    <p v-if="!active.reusable" class="alert alert-warning text-xs"><Icon name="info" /> Ce fichier est sur « {{ active.disk_label }} », pas sur le disque des médias ({{ config.mediaDisk }}) : migrez-le pour le réutiliser dans les contenus.</p>
                </div>
            </aside>
        </div>

        <!-- Pied du sélecteur -->
        <div v-if="picker" class="flex flex-wrap items-center justify-end gap-2 border-t border-line pt-2">
            <span class="mr-auto text-xs text-subtle">{{ selection.size ? `${selection.size} fichier(s) sélectionné(s)` : (multiple ? 'Sélectionnez un ou plusieurs fichiers.' : 'Sélectionnez un fichier.') }}</span>
            <button type="button" class="btn btn-ghost" @click="emit('cancel')">Annuler</button>
            <button type="button" class="btn btn-primary" :disabled="!selection.size" @click="confirmPick"><Icon name="check" /> {{ multiple ? 'Ajouter la sélection' : 'Choisir' }}</button>
        </div>
    </div>
</template>
