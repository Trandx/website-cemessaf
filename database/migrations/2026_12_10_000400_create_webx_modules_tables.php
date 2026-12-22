<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Web-X — modules : personnalisation (thèmes versionnés), profils de contact,
 * rendez-vous, permissions par rôle et préférences de notification.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Thème du site public : une ligne par version (brouillon, publiée, archivée).
        Schema::create('themes', function (Blueprint $table) {
            $table->id();
            $table->string('status', 16)->index(); // draft | published | archived
            $table->json('tokens');                // couleurs, typographie, apparence
            $table->json('logos')->nullable();     // chemins des logos et favicon
            $table->string('label')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('contact_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->string('country_code', 6)->default('+237');
            $table->string('phone', 32)->nullable();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_in_widget')->default(true);
            $table->boolean('use_for_appointments')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('contact_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24); // phone | whatsapp | telegram | messenger | instagram | sms | email | other
            $table->string('label')->nullable();
            $table->string('value')->nullable();            // numéro ou identifiant (vide = numéro du profil)
            $table->string('url')->nullable();              // URL explicite (remplace la génération)
            $table->string('prefilled_message', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Boutons de contact spécifiques à certaines pages (pages, services, actualités, événements).
        Schema::create('contactables', function (Blueprint $table) {
            $table->foreignId('contact_profile_id')->constrained()->cascadeOnDelete();
            $table->morphs('contactable');
            $table->primary(['contact_profile_id', 'contactable_type', 'contactable_id']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contact_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 32);
            $table->string('reason', 150);
            $table->date('preferred_date');
            $table->string('preferred_time', 5);
            $table->text('message')->nullable();
            $table->string('status', 16)->default('pending')->index(); // pending | confirmed | refused | rescheduled | completed | cancelled
            $table->date('scheduled_date')->nullable();   // date confirmée ou proposée
            $table->string('scheduled_time', 5)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['status', 'preferred_date']);
        });

        Schema::create('appointment_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 16); // comment | status | email
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16)->nullable();
            $table->text('body')->nullable();
            $table->boolean('visible_to_visitor')->default(false);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->string('role', 32);
            $table->string('permission', 64);
            $table->primary(['role', 'permission']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_by_email')->default(true)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('notify_by_email'));
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('appointment_activities');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('contactables');
        Schema::dropIfExists('contact_channels');
        Schema::dropIfExists('contact_profiles');
        Schema::dropIfExists('themes');
    }
};
