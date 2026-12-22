<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Nouvelles permissions (médiathèque, stockage, système) : accordées selon les valeurs
 * par défaut aux rôles d'une installation existante, sans toucher aux réglages déjà faits.
 */
return new class extends Migration
{
    private const NEW = ['media.view', 'media.manage', 'storage.manage', 'system.manage'];

    public function up(): void
    {
        if (! DB::table('role_permissions')->exists()) {
            return; // matrice non personnalisée : les valeurs par défaut s'appliquent déjà
        }
        foreach (config('permissions.defaults') as $role => $permissions) {
            foreach (array_intersect($permissions, self::NEW) as $permission) {
                DB::table('role_permissions')->insertOrIgnore(['role' => $role, 'permission' => $permission]);
            }
        }
        Cache::forget('permissions.matrix');
    }

    public function down(): void
    {
        DB::table('role_permissions')->whereIn('permission', self::NEW)->delete();
    }
};
