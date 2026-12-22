<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Slide;
use App\Models\Video;
use App\Services\AuditLogger;
use App\Services\Social\SocialDistributor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Actions rapides de cycle de vie depuis les listes : publier, dépublier,
 * archiver, restaurer. La publication d'un événement déclenche ses diffusions.
 */
class PublicationController extends Controller
{
    private const TYPES = [
        'pages' => Page::class, 'services' => Service::class, 'posts' => Post::class,
        'videos' => Video::class, 'slides' => Slide::class, 'albums' => Album::class,
    ];

    public function __invoke(Request $request, string $type, int $id, AuditLogger $audit, SocialDistributor $social): RedirectResponse
    {
        $model = (self::TYPES[$type])::query()->findOrFail($id);
        $this->authorize('publish', $model);
        $action = $request->input('action', $model->status === ContentStatus::Published ? 'unpublish' : 'publish');
        abort_unless(in_array($action, ['publish', 'unpublish', 'archive', 'restore'], true), 422);

        if ($action === 'publish' && $model instanceof Video && ! $model->youtube_id) {
            return back()->with('error', 'Renseignez l’URL YouTube de la vidéo avant de la publier.');
        }

        [$status, $date] = match ($action) {
            'publish' => [ContentStatus::Published, $model->published_at?->isFuture() ? $model->published_at : now()],
            'unpublish', 'restore' => [ContentStatus::Draft, $model->published_at],
            'archive' => [ContentStatus::Archived, $model->published_at],
        };
        $model->status = $status;
        $model->published_at = $date;
        $model->save();

        if ($model instanceof Post && $model->isEvent() && $model->isPublished()) {
            $social->dispatchPending($model);
        }

        $label = $model->getAttribute('title') ?? '#'.$model->getKey();
        $audit->log('content.'.$action, ucfirst($this->verb($action))." de « {$label} »", $model);

        return back()->with('success', match ($action) {
            'publish' => $model->isScheduled() ? "« {$label} » est programmé." : "« {$label} » est en ligne.",
            'unpublish' => "« {$label} » est repassé en brouillon.",
            'archive' => "« {$label} » est archivé : il n’apparaît plus sur le site.",
            'restore' => "« {$label} » est restauré en brouillon.",
        });
    }

    private function verb(string $action): string
    {
        return ['publish' => 'publication', 'unpublish' => 'dépublication', 'archive' => 'archivage', 'restore' => 'restauration'][$action];
    }
}
