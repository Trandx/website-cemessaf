<?php

use App\Support\HomeLayout;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sections de la page d'accueil, choisies et ordonnées depuis le CMS.
 * Les sections par défaut reprennent l'ordre existant : le site ne change pas à la migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40)->index();
            $table->string('title', 160)->nullable();
            $table->string('lead', 500)->nullable();
            $table->text('body')->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        $now = now();
        DB::table('home_sections')->insert(array_map(fn ($row) => $row + ['created_at' => $now, 'updated_at' => $now], HomeLayout::defaultRows()));
    }

    public function down(): void
    {
        Schema::dropIfExists('home_sections');
    }
};
