<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Descriptions d'albums en Markdown : longueur portée à 5 000 caractères (texte existant conservé, compatible Markdown). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('albums', fn (Blueprint $table) => $table->text('description')->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('albums', fn (Blueprint $table) => $table->string('description', 1000)->nullable()->change());
    }
};
