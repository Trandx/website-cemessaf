<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Identité visuelle séparée du thème : les logos du thème publié deviennent les logos
 * de l'organisation (paramètre brand_logos). Les fichiers ne bougent pas.
 * La colonne themes.logos est conservée (historique des anciennes versions).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('settings')->where('key', 'brand_logos')->exists()) {
            return;
        }
        $theme = DB::table('themes')->where('status', 'published')->first()
            ?? DB::table('themes')->where('status', 'draft')->first();
        $logos = $theme?->logos ? json_decode($theme->logos, true) : [];
        DB::table('settings')->insert(['key' => 'brand_logos', 'value' => json_encode($logos ?: [], JSON_UNESCAPED_SLASHES), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'brand_logos')->delete();
    }
};
