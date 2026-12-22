<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Matrice rôle → permissions. Valeurs par défaut dans config/permissions.php,
 * personnalisables en base (role_permissions) par le super administrateur.
 */
final class Permissions
{
    private const CACHE_KEY = 'permissions.matrix';

    /** @return array<string, string> clé => libellé */
    public static function all(): array
    {
        return array_merge(...array_values(config('permissions.groups')));
    }

    /** @return array<string, list<string>> */
    public static function matrix(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $matrix = config('permissions.defaults');
            if (Schema::hasTable('role_permissions') && DB::table('role_permissions')->exists()) {
                $matrix = ['admin' => [], 'editor' => [], 'contributor' => []];
                foreach (DB::table('role_permissions')->get() as $row) {
                    $matrix[$row->role][] = $row->permission;
                }
            }

            return $matrix;
        });
    }

    public static function roleHas(Role $role, string $permission): bool
    {
        return $role === Role::SuperAdmin || in_array($permission, self::matrix()[$role->value] ?? [], true);
    }

    public static function check(?User $user, string $permission): bool
    {
        return $user !== null && $user->is_active && $user->role !== null && self::roleHas($user->role, $permission);
    }

    /** @param array<string, list<string>> $matrix */
    public static function save(array $matrix): void
    {
        $valid = array_keys(self::all());
        DB::transaction(function () use ($matrix, $valid) {
            DB::table('role_permissions')->delete();
            foreach (['admin', 'editor', 'contributor'] as $role) {
                foreach (array_intersect($matrix[$role] ?? [], $valid) as $permission) {
                    DB::table('role_permissions')->insert(['role' => $role, 'permission' => $permission]);
                }
            }
        });
        self::flush();
    }

    public static function reset(): void
    {
        self::save(config('permissions.defaults'));
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
