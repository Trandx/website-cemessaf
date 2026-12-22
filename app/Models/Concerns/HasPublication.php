<?php

namespace App\Models\Concerns;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Statut de publication commun aux contenus éditoriaux.
 *
 * - « Publié » avec une date future devient automatiquement « Programmé » ;
 * - « Programmé » dont la date est atteinte devient « Publié »
 *   (à l'enregistrement, ou par la tâche planifiée content:publish-scheduled) ;
 * - seul un contenu « Publié » dont la date est atteinte est visible.
 */
trait HasPublication
{
    public function initializeHasPublication(): void
    {
        $this->mergeCasts([
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ]);
    }

    public static function bootHasPublication(): void
    {
        static::saving(function ($model) {
            $status = $model->status;
            if ($status === ContentStatus::Published || $status === ContentStatus::Scheduled) {
                if ($model->published_at === null) {
                    $model->published_at = now();
                }
                $model->status = $model->published_at->isFuture() ? ContentStatus::Scheduled : ContentStatus::Published;
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), ContentStatus::Published->value)
            ->where(function (Builder $q) {
                $q->whereNull($this->qualifyColumn('published_at'))
                    ->orWhere($this->qualifyColumn('published_at'), '<=', now());
            });
    }

    public function scopeDue(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), ContentStatus::Scheduled->value)
            ->where($this->qualifyColumn('published_at'), '<=', now());
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), '!=', ContentStatus::Archived->value);
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published
            && ($this->published_at === null || $this->published_at->lte(now()));
    }

    public function isScheduled(): bool
    {
        return $this->status === ContentStatus::Scheduled;
    }

    public function isArchived(): bool
    {
        return $this->status === ContentStatus::Archived;
    }
}
