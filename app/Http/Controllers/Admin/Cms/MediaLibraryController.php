<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Models\MediaFolder;
use App\Services\MediaService;
use App\Services\MediaUsage;
use App\Services\Storage\StorageManager;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Médiathèque : page (application Vue.js) et API JSON consommée par cette page
 * et par le sélecteur de médias des formulaires. Laravel reste la source de vérité :
 * validation, autorisations et règles métier sont ici, l'interface ne fait qu'afficher.
 */
class MediaLibraryController extends Controller
{
    use HandlesContent;

    public function __construct(private StorageManager $storage, private MediaService $media, private MediaUsage $usage) {}

    public function page(): View
    {
        $this->authorize('media.view');

        return view('admin.cms.media.index', ['config' => $this->clientConfig()]);
    }

    /** Liste paginée et filtrée. */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('media.view');
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', Rule::in(['image', 'video', 'file', 'document'])],
            'folder' => ['nullable', 'string', 'max:20'],
            'disk' => ['nullable', 'string', 'max:40'],
            'sort' => ['nullable', Rule::in(['recent', 'name', 'size'])],
            'reusable' => ['nullable', 'boolean'],
        ]);

        $query = MediaFile::query()->with('uploader:id,name')->search($data['q'] ?? null)
            ->when($data['kind'] ?? null, fn ($q, $k) => $q->where('kind', $k))
            ->when($data['disk'] ?? null, fn ($q, $d) => $q->where('disk', $d))
            ->when($request->boolean('reusable'), fn ($q) => $q->where('disk', $this->storage->mediaDisk()));

        $folder = $data['folder'] ?? null;
        if ($folder === 'none') {
            $query->whereNull('folder_id');
        } elseif ($folder && ctype_digit($folder)) {
            $query->whereIn('folder_id', MediaFolder::query()->findOrFail((int) $folder)->descendantIds());
        }

        match ($data['sort'] ?? 'recent') {
            'name' => $query->orderBy('name'),
            'size' => $query->orderByDesc('size'),
            default => $query->latest('id'),
        };

        $page = $query->paginate(config('media.per_page'))->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (MediaFile $f) => $this->present($f))->all(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(MediaFile $file): JsonResponse
    {
        $this->authorize('media.view');

        return response()->json(['data' => $this->present($file, withUsage: true)]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('media.manage');
        $request->validate([
            'file' => ['required', 'file', 'max:'.config('media.max_upload_kb')],
            'folder_id' => ['nullable', 'integer', Rule::exists('media_folders', 'id')],
            'alt' => ['nullable', 'string', 'max:255'],
        ], [], ['file' => 'fichier']);

        $upload = $request->file('file');
        $meta = ['folder_id' => $request->integer('folder_id') ?: null, 'alt' => $request->input('alt'), 'uploaded_by' => $request->user()->id];
        try {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($upload->getRealPath());
            if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $stored = $this->media->storeImage($upload, 'media', $meta);
                $file = MediaFile::query()->where(['disk' => $stored['disk'], 'path' => $stored['path']])->firstOrFail();
            } else {
                $file = $this->media->storeFile($upload, $meta);
            }
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => ['file' => [$e->getMessage()]]], 422);
        }
        $this->audit('media.uploaded', "Ajout de « {$file->name} » à la médiathèque", $file);

        return response()->json(['data' => $this->present($file), 'message' => "« {$file->name} » ajouté."], 201);
    }

    public function update(Request $request, MediaFile $file): JsonResponse
    {
        $this->authorize('media.manage');
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'alt' => ['sometimes', 'nullable', 'string', 'max:255'],
            'folder_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media_folders', 'id')],
        ], [], ['name' => 'nom', 'alt' => 'texte alternatif']);
        $file->update($data);

        return response()->json(['data' => $this->present($file->fresh(), withUsage: true), 'message' => 'Fichier mis à jour.']);
    }

    public function destroy(MediaFile $file): JsonResponse
    {
        $this->authorize('media.manage');
        $refs = $this->usage->references($file->path);
        if ($refs) {
            return response()->json(['message' => "« {$file->name} » est utilisé par ".count($refs).' contenu(s) : retirez-le d’abord de ces contenus.', 'usages' => $this->usageLabels($refs)], 409);
        }
        $disk = \Illuminate\Support\Facades\Storage::disk($file->disk);
        $file->isImage() ? $disk->delete(Media::variantPaths($file->path)) : $disk->delete($file->path);
        $file->delete();
        $this->audit('media.deleted', "Suppression de « {$file->name} » de la médiathèque", $file);

        return response()->json(['message' => "« {$file->name} » supprimé."]);
    }

    /** Déplacement groupé vers un dossier (organisation virtuelle : aucun lien cassé). */
    public function move(Request $request): JsonResponse
    {
        $this->authorize('media.manage');
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
            'folder_id' => ['nullable', 'integer', Rule::exists('media_folders', 'id')],
        ]);
        $count = MediaFile::query()->whereIn('id', $data['ids'])->update(['folder_id' => $data['folder_id'] ?? null]);

        return response()->json(['message' => "{$count} fichier(s) déplacé(s)."]);
    }

    public function folders(): JsonResponse
    {
        $this->authorize('media.view');
        $counts = MediaFile::query()->selectRaw('folder_id, count(*) as total')->groupBy('folder_id')->pluck('total', 'folder_id');

        return response()->json([
            'data' => MediaFolder::query()->orderBy('name')->get(['id', 'parent_id', 'name'])->map(fn ($f) => $f->toArray() + ['count' => (int) ($counts[$f->id] ?? 0)]),
            'unfiled' => (int) ($counts[''] ?? $counts[null] ?? 0),
            'total' => MediaFile::query()->count(),
        ]);
    }

    public function storeFolder(Request $request): JsonResponse
    {
        $this->authorize('media.manage');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'regex:/^[^\/\\\\<>]+$/u'],
            'parent_id' => ['nullable', 'integer', Rule::exists('media_folders', 'id')],
        ], ['name.regex' => 'Le nom ne peut pas contenir / \\ < >.'], ['name' => 'nom du dossier']);
        if (MediaFolder::query()->where('parent_id', $data['parent_id'] ?? null)->where('name', $data['name'])->exists()) {
            return response()->json(['message' => 'Un dossier porte déjà ce nom ici.', 'errors' => ['name' => ['Un dossier porte déjà ce nom ici.']]], 422);
        }
        $folder = MediaFolder::query()->create($data);

        return response()->json(['data' => $folder, 'message' => "Dossier « {$folder->name} » créé."], 201);
    }

    public function updateFolder(Request $request, MediaFolder $folder): JsonResponse
    {
        $this->authorize('media.manage');
        $data = $request->validate(['name' => ['required', 'string', 'max:120', 'regex:/^[^\/\\\\<>]+$/u']], [], ['name' => 'nom du dossier']);
        $folder->update($data);

        return response()->json(['data' => $folder, 'message' => 'Dossier renommé.']);
    }

    /** Supprime un dossier : ses fichiers et sous-dossiers remontent dans le dossier parent. */
    public function destroyFolder(MediaFolder $folder): JsonResponse
    {
        $this->authorize('media.manage');
        DB::transaction(function () use ($folder) {
            MediaFile::query()->where('folder_id', $folder->id)->update(['folder_id' => $folder->parent_id]);
            MediaFolder::query()->where('parent_id', $folder->id)->update(['parent_id' => $folder->parent_id]);
            $folder->delete();
        });

        return response()->json(['message' => "Dossier « {$folder->name} » supprimé ; son contenu a été déplacé dans le dossier parent."]);
    }

    /** Indexe les fichiers présents sur le disque des médias mais absents de la médiathèque. */
    public function sync(): JsonResponse
    {
        $this->authorize('media.manage');
        \Illuminate\Support\Facades\Artisan::call('media:sync');

        return response()->json(['message' => trim(\Illuminate\Support\Facades\Artisan::output()) ?: 'Médiathèque synchronisée.']);
    }

    /** Représentation JSON d'un fichier (aucun chemin système, aucune clé). */
    public function present(MediaFile $f, bool $withUsage = false): array
    {
        $reusable = $f->disk === $this->storage->mediaDisk();
        $data = [
            'id' => $f->id,
            'name' => $f->name,
            'original_name' => $f->original_name,
            'kind' => $f->kind,
            'mime_type' => $f->mime_type,
            'size' => $f->size,
            'size_human' => Number::fileSize($f->size, 1),
            'width' => $f->width,
            'height' => $f->height,
            'alt' => $f->alt,
            'folder_id' => $f->folder_id,
            'disk' => $f->disk,
            'disk_label' => $this->storage->label($f->disk),
            'location' => $f->location(),
            'thumb' => $f->isImage() ? $f->url('sm') : null,
            'preview' => $f->url('md'),
            'url' => $f->url('lg'),
            'stable_url' => $f->kind === 'document' ? null : route('files.show', ['path' => $f->path]),
            'reusable' => $reusable,
            'created_at' => $f->created_at?->toIso8601String(),
            'created_human' => $f->created_at?->translatedFormat('j M Y, H\hi'),
            'uploaded_by' => $f->uploader?->name,
        ];
        if ($withUsage) {
            $data['usages'] = $this->usageLabels($this->usage->references($f->path));
        }

        return $data;
    }

    private function usageLabels(array $refs): array
    {
        return collect($refs)->map(fn ($r) => $r['label'].' n° '.$r['id'])->unique()->values()->all();
    }

    public function clientConfig(): array
    {
        $user = auth()->user();

        return [
            'endpoints' => [
                'files' => route('admin.api.media.index'),
                'folders' => route('admin.api.media.folders'),
                'upload' => route('admin.api.media.store'),
                'move' => route('admin.api.media.move'),
                'sync' => route('admin.api.media.sync'),
                'folder' => route('admin.api.media.folders.store'),
            ],
            'canManage' => $user->can('media.manage'),
            'maxUploadKb' => (int) config('media.max_upload_kb'),
            'accept' => 'image/jpeg,image/png,image/webp,'.implode(',', array_keys(config('media.file_mimes'))),
            'mediaDisk' => $this->storage->label($this->storage->mediaDisk()),
            'disks' => collect($this->storage->available())->except('local')->map(fn ($d, $k) => ['value' => $k, 'label' => $d['label']])->values(),
        ];
    }
}
