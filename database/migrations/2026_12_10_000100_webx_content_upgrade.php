<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Web-X — enrichissement des contenus :
 *  - événements : modalités de participation et lien d'inscription ;
 *  - médiathèque rattachée aux contenus (galerie d'images, vidéos téléversées ou YouTube).
 * Les statuts « programmé » et « archivé » utilisent la colonne status existante.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->text('event_participation')->nullable()->after('event_location');
            $table->string('event_registration_url')->nullable()->after('event_participation');
            $table->index(['type', 'status', 'published_at']);
        });

        Schema::create('media_items', function (Blueprint $table) {
            $table->id();
            $table->morphs('mediable');
            $table->string('collection', 24)->default('gallery'); // gallery | videos
            $table->string('kind', 16);                           // image | video | youtube
            $table->string('path')->nullable();                   // image : chemin de base WebP ; vidéo : fichier
            $table->string('youtube_id', 11)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('caption', 500)->nullable();
            $table->string('alt')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['mediable_type', 'mediable_id', 'collection']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_items');
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['type', 'status', 'published_at']);
            $table->dropColumn(['event_participation', 'event_registration_url']);
        });
    }
};
