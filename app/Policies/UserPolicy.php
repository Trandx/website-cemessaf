<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Support\Permissions;

/**
 * Gestion des comptes : réservée aux administrateurs.
 * Un administrateur ne peut ni gérer un compte de rang supérieur ou égal au sien
 * (sauf le sien via « Mon profil »), ni attribuer un rôle supérieur au sien.
 * Personne ne peut supprimer ou désactiver son propre compte.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return Permissions::check($user, 'users.manage');
    }

    public function create(User $user): bool
    {
        return Permissions::check($user, 'users.manage');
    }

    public function update(User $user, User $target): bool
    {
        return Permissions::check($user, 'users.manage') && $user->role->rank() > $target->role->rank();
    }

    public function delete(User $user, User $target): bool
    {
        return $user->id !== $target->id && $this->update($user, $target);
    }

    public function assignRole(User $user, Role $role): bool
    {
        return Permissions::check($user, 'users.manage') && $user->role->rank() > $role->rank();
    }
}
