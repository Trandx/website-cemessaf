<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Réseaux sociaux : intégrations (identifiants chiffrés), publications par
 * plateforme et historique des tentatives.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_integrations', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 32)->index();
            $table->string('name');
            $table->string('account_id')->nullable();      // page, canal, organisation, numéro…
            $table->string('account_name')->nullable();    // nom renvoyé par la plateforme lors du test
            $table->text('credentials')->nullable();       // JSON chiffré (AES-256, clé APP_KEY)
            $table->json('settings')->nullable();          // paramètres non secrets
            $table->boolean('is_active')->default(true);
            $table->string('status', 16)->default('unknown'); // unknown | connected | error | expired
            $table->text('last_error')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('last_refreshed_at')->nullable();
            $table->timestamp('expiry_notified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('social_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_integration_id')->nullable()->constrained()->nullOnDelete();
            $table->string('platform', 32);
            $table->string('integration_name');            // conservé même si l'intégration est supprimée
            $table->string('status', 16)->default('pending')->index(); // pending | processing | published | failed | cancelled
            $table->text('message')->nullable();           // texte personnalisé (sinon texte généré)
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('external_id')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->text('error')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['post_id', 'social_integration_id']);
        });

        Schema::create('social_publication_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_publication_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt')->default(0);
            $table->string('status', 16);
            $table->string('message', 1000)->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_publication_logs');
        Schema::dropIfExists('social_publications');
        Schema::dropIfExists('social_integrations');
    }
};
