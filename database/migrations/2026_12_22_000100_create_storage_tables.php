<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stockage : disques distants compatibles S3 (RustFS…) configurés depuis l'administration,
 * médiathèque (index des fichiers et dossiers virtuels) et journal des migrations de stockage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_disks', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40)->unique();          // nom du disque Laravel (ex. rustfs)
            $table->string('label', 120);
            $table->string('driver', 20)->default('s3');
            $table->string('endpoint')->nullable();
            $table->string('region', 60)->default('us-east-1');
            $table->string('bucket', 120);
            $table->string('root', 190)->nullable();       // préfixe dans le bucket
            $table->text('credentials')->nullable();       // chiffré : access_key, secret_key
            $table->boolean('use_path_style_endpoint')->default(true);
            $table->string('public_url')->nullable();      // URL publique ou CDN
            $table->string('url_mode', 10)->default('public'); // public | signed
            $table->unsignedSmallInteger('signed_ttl')->default(60); // minutes
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_tested_at')->nullable();
            $table->boolean('last_test_ok')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('media_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('media_folders')->cascadeOnDelete();
            $table->string('name', 120);
            $table->timestamps();
            $table->unique(['parent_id', 'name']);
        });

        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 40);
            $table->string('path');                        // image : chemin de base des variantes WebP ; sinon fichier
            $table->string('kind', 12);                    // image | video | document | file
            $table->foreignId('folder_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->string('name', 190);                   // nom affiché (modifiable)
            $table->string('original_name', 190)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('checksum', 64)->nullable();    // sha256
            $table->string('alt', 255)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['disk', 'path']);
            $table->index(['kind', 'created_at']);
        });

        // Chaque document mémorise son disque : changer de disque n'affecte pas les fichiers existants.
        Schema::table('documents', function (Blueprint $table) {
            $table->string('disk', 40)->default('local')->after('path');
        });

        Schema::create('storage_migration_items', function (Blueprint $table) {
            $table->id();
            $table->string('source_disk', 40);
            $table->string('target_disk', 40);
            $table->string('path');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->string('status', 12);                  // migrated | skipped | failed
            $table->string('error', 500)->nullable();
            $table->timestamps();
            $table->unique(['source_disk', 'target_disk', 'path']);
            $table->index(['target_disk', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storage_migration_items');
        Schema::table('documents', fn (Blueprint $table) => $table->dropColumn('disk'));
        Schema::dropIfExists('media_files');
        Schema::dropIfExists('media_folders');
        Schema::dropIfExists('storage_disks');
    }
};
