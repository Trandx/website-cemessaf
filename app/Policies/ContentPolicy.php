<?php

namespace App\Policies;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Photo;
use App\Models\Site;
use App\Models\Slide;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;

/**
 * Autorisations sur les contenus, fondées sur la matrice de permissions
 * (config/permissions.php, modifiable par le super administrateur) :
 *  - content.create  : créer et modifier ses propres brouillons ;
 *  - content.publish : modifier tous les contenus, publier, programmer, archiver ;
 *  - content.delete  : supprimer ;
 *  - structure.manage : carrousels et catégories ; sites.manage : implantations.
 * Le super administrateur est autorisé globalement par Gate::before.
 */
class ContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Model $model): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return Permissions::check($user, 'content.create');
    }

    public function update(User $user, Model $model): bool
    {
        if ($model instanceof Site) {
            return Permissions::check($user, 'sites.manage');
        }
        if ($model instanceof Slide || $model instanceof Category) {
            return Permissions::check($user, 'structure.manage');
        }
        if (Permissions::check($user, 'content.publish')) {
            return true;
        }
        if ($model instanceof Photo) {
            $model = $model->album;
        }

        return Permissions::check($user, 'content.create')
            && $model->getAttribute('author_id') === $user->id
            && $model->getAttribute('status') === ContentStatus::Draft;
    }

    public function publish(User $user, Model|string|null $model = null): bool
    {
        return Permissions::check($user, 'content.publish');
    }

    public function delete(User $user, Model $model): bool
    {
        if ($model instanceof Site) {
            return Permissions::check($user, 'sites.manage');
        }
        if ($model instanceof Slide || $model instanceof Category) {
            return Permissions::check($user, 'structure.manage');
        }

        return Permissions::check($user, 'content.delete');
    }
}
