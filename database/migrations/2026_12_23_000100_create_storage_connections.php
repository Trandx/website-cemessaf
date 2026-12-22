<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Accès aux fichiers : les paramètres de connexion (fournisseur, endpoint, région, clés,
 * path-style, SSL) deviennent des « connexions » réutilisables. Les espaces de stockage
 * (table storage_disks) ne gardent que leur emplacement (bucket, préfixe) et leur mode
 * d'accès : un espace public et un espace privé peuvent ainsi partager le même serveur
 * RustFS et le même compte sans configuration dupliquée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_connections', function (Blueprint $table) {
            $table->id();
            $table->string('label', 120);
            $table->string('provider', 20)->default('rustfs');   // rustfs | minio | aws | other
            $table->string('endpoint', 255)->nullable();          // hôte[:port] (sans schéma) ; vide pour AWS
            $table->boolean('use_ssl')->default(true);
            $table->string('region', 60)->default('us-east-1');
            $table->boolean('use_path_style_endpoint')->default(true);
            $table->text('credentials')->nullable();              // chiffré (APP_KEY)
            $table->timestamp('last_tested_at')->nullable();
            $table->boolean('last_test_ok')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('storage_disks', function (Blueprint $table) {
            $table->foreignId('connection_id')->nullable()->after('driver')->constrained('storage_connections')->restrictOnDelete();
            $table->string('cdn_url', 255)->nullable()->after('public_url');
        });

        // Reprise des disques existants : une connexion par combinaison endpoint/région/clé.
        $seen = [];
        foreach (DB::table('storage_disks')->orderBy('id')->get() as $disk) {
            $parts = parse_url((string) $disk->endpoint) ?: [];
            $host = ($parts['host'] ?? $disk->endpoint).(isset($parts['port']) ? ':'.$parts['port'] : '');
            $ssl = ($parts['scheme'] ?? 'https') === 'https';
            $access = rescue(fn () => json_decode(decrypt($disk->credentials, false), true)['access_key'] ?? '', '', false);
            $signature = implode('|', [$host, $ssl, $disk->region, (int) $disk->use_path_style_endpoint, $access]);
            $seen[$signature] ??= DB::table('storage_connections')->insertGetId([
                'label' => 'Connexion — '.($host ?: 'S3'), 'provider' => 'rustfs', 'endpoint' => $host ?: null, 'use_ssl' => $ssl,
                'region' => $disk->region ?: 'us-east-1', 'use_path_style_endpoint' => (bool) $disk->use_path_style_endpoint,
                'credentials' => $disk->credentials, 'last_tested_at' => $disk->last_tested_at, 'last_test_ok' => $disk->last_test_ok,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('storage_disks')->where('id', $disk->id)->update(['connection_id' => $seen[$signature]]);
        }

        Schema::table('storage_disks', function (Blueprint $table) {
            $table->dropColumn(['endpoint', 'region', 'use_path_style_endpoint', 'credentials']);
        });
    }

    public function down(): void
    {
        Schema::table('storage_disks', function (Blueprint $table) {
            $table->string('endpoint', 255)->nullable();
            $table->string('region', 60)->default('us-east-1');
            $table->boolean('use_path_style_endpoint')->default(true);
            $table->text('credentials')->nullable();
        });
        foreach (DB::table('storage_disks')->whereNotNull('connection_id')->get() as $disk) {
            $c = DB::table('storage_connections')->find($disk->connection_id);
            DB::table('storage_disks')->where('id', $disk->id)->update([
                'endpoint' => $c->endpoint ? ($c->use_ssl ? 'https://' : 'http://').$c->endpoint : null,
                'region' => $c->region, 'use_path_style_endpoint' => $c->use_path_style_endpoint, 'credentials' => $c->credentials,
            ]);
        }
        Schema::table('storage_disks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('connection_id');
            $table->dropColumn('cdn_url');
        });
        Schema::dropIfExists('storage_connections');
    }
};
