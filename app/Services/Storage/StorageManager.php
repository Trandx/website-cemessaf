<?php

namespace App\Services\Storage;

use App\Models\StorageDisk;
use App\Support\Settings;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Point d'entrée unique du stockage des fichiers.
 *
 * - Enregistre à l'exécution les disques distants configurés dans l'administration
 *   (table storage_disks) dans le système Filesystem de Laravel : le reste du code
 *   n'utilise que l'API Storage, indépendante du fournisseur.
 * - Désigne le disque des médias publics et celui des documents privés.
 * - Produit les URL publiques ou temporaires signées selon le disque.
 */
class StorageManager
{
    private const CACHE_KEY = 'storage.disks';

    /** Disques intégrés, toujours disponibles. */
    public const BUILT_IN = [
        'public' => 'Serveur — fichiers publics (storage/app/public)',
        'local' => 'Serveur — fichiers privés (storage/app/private)',
    ];

    private ?array $resolved = null;

    /** À appeler au démarrage : rend les disques gérés disponibles via Storage::disk(nom). */
    public function register(): void
    {
        foreach ($this->managedConfigs() as $name => $config) {
            config(["filesystems.disks.$name" => $config]);
        }
    }

    /** @return array<string, array> configurations des disques gérés actifs, mises en cache */
    public function managedConfigs(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('storage_disks')) {
                    return [];
                }

                return StorageDisk::query()->with('server')->where('is_active', true)->whereNotNull('connection_id')->get()
                    ->mapWithKeys(fn (StorageDisk $d) => [$d->name => $d->toDiskConfig()])->all();
            });
        } catch (Throwable) {
            return []; // base indisponible (installation, maintenance) : disques intégrés seulement
        }
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->resolved = null;
        $this->register();
    }

    /**
     * Disques utilisables : intégrés, définis dans .env (rustfs), gérés depuis l'administration.
     *
     * url_mode : « public » (URL publiques), « signed » (privé, URL signées), « private » (privé local).
     *
     * @return array<string, array{label: string, cloud: bool, managed: bool, url_mode: string}>
     */
    public function available(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }
        $disks = [];
        foreach (self::BUILT_IN as $name => $label) {
            $disks[$name] = ['label' => $label, 'cloud' => false, 'managed' => false, 'url_mode' => $name === 'local' ? 'private' : 'public'];
        }
        foreach (['rustfs', 'rustfs-private'] as $env) {
            if (filled(config("filesystems.disks.$env.bucket"))) {
                $disks[$env] = ['label' => config("filesystems.disks.$env.webx.label"), 'cloud' => true, 'managed' => false, 'url_mode' => config("filesystems.disks.$env.webx.url_mode", 'public')];
            }
        }
        foreach ($this->managedConfigs() as $name => $config) {
            $disks[$name] = ['label' => $config['webx']['label'] ?? $name, 'cloud' => true, 'managed' => true, 'url_mode' => $config['webx']['url_mode'] ?? 'public'];
        }

        return $this->resolved = $disks;
    }

    public function exists(string $disk): bool
    {
        return isset($this->available()[$disk]);
    }

    public function label(string $disk): string
    {
        return $this->available()[$disk]['label'] ?? $disk;
    }

    public function isPrivate(string $disk): bool
    {
        return in_array($this->available()[$disk]['url_mode'] ?? 'public', ['private', 'signed'], true);
    }

    /** Stockage public : médias diffusés (images, vidéos, logos, fichiers de la médiathèque). */
    public function mediaDisk(): string
    {
        $disk = Settings::get('storage_media_disk', 'public');

        return $this->exists($disk) && ! $this->isPrivate($disk) ? $disk : 'public';
    }

    /** Stockage privé : documents, jamais exposés directement (accès après autorisation). */
    public function documentsDisk(): string
    {
        $disk = Settings::get('storage_documents_disk', 'local');

        return $this->exists($disk) && $this->isPrivate($disk) ? $disk : 'local';
    }

    public function media(): Filesystem
    {
        return Storage::disk($this->mediaDisk());
    }

    public function documents(): Filesystem
    {
        return Storage::disk($this->documentsDisk());
    }

    /** URL d'un fichier : publique, ou temporaire signée si le disque l'exige. Null pour un disque privé local. */
    public function url(string $disk, string $path): ?string
    {
        $mode = $this->available()[$disk]['url_mode'] ?? 'public';
        if ($mode === 'private') {
            return null;
        }
        $storage = Storage::disk($disk);
        if ($mode === 'signed') {
            $ttl = (int) (config("filesystems.disks.$disk.webx.signed_ttl") ?: 60);

            return $storage->temporaryUrl($path, now()->addMinutes($ttl));
        }

        return $storage->url($path);
    }

    /**
     * Origines à autoriser dans la CSP (img-src, media-src) : URL publique ou point
     * d'accès de chaque disque distant actif.
     *
     * @return list<string>
     */
    public function origins(): array
    {
        $origins = [];
        foreach ($this->available() as $name => $meta) {
            if (! $meta['cloud'] || $meta['url_mode'] !== 'public') {
                continue; // un espace privé n'est jamais chargé par le navigateur sur le site
            }
            $config = config("filesystems.disks.$name", []);
            foreach (array_filter([$config['url'] ?? null, $config['webx']['public_url'] ?? null, $config['webx']['cdn_url'] ?? null, $config['endpoint'] ?? null]) as $url) {
                $origins[] = self::origin($url);
                if (! ($config['use_path_style_endpoint'] ?? false) && ! empty($config['bucket']) && ($host = parse_url($url, PHP_URL_HOST))) {
                    $origins[] = self::origin(str_replace($host, $config['bucket'].'.'.$host, $url)); // adressage virtuel
                }
            }
        }

        return array_values(array_unique(array_filter($origins)));
    }

    public static function origin(?string $url): ?string
    {
        $parts = $url ? parse_url($url) : false;
        if (! $parts || empty($parts['scheme']) || empty($parts['host']) || ! in_array($parts['scheme'], ['http', 'https'], true)) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    /**
     * Diagnostic complet d'un espace (réseau, identifiants, bucket, IAM, exposition).
     * Voir StorageDiagnostics.
     */
    public function diagnose(array $config): array
    {
        $bases = array_values(array_filter([$config['webx']['cdn_url'] ?? null, $config['webx']['public_url'] ?? null]));

        return app(StorageDiagnostics::class)->run(
            array_intersect_key($config, array_flip(['key', 'secret', 'region', 'endpoint', 'use_path_style_endpoint'])),
            (string) ($config['bucket'] ?? ''),
            $config['root'] ?? null,
            ($config['webx']['url_mode'] ?? 'public') === 'public' ? 'public' : 'signed',
            $bases,
        );
    }

    /** Message d'erreur compréhensible à partir d'une exception Flysystem / AWS. */
    public static function explain(Throwable $e, array $config = []): string
    {
        return app(StorageDiagnostics::class)->explain($e, '', (string) ($config['bucket'] ?? ''));
    }

    /**
     * Remise d'un fichier privé, après autorisation par l'appelant : flux servi par le site
     * (disque local) ou redirection vers une URL S3 signée de courte durée (espace privé).
     * Aucune URL permanente n'est jamais produite pour un fichier privé.
     */
    public function deliver(string $disk, string $path, string $filename, ?string $mime = null): \Symfony\Component\HttpFoundation\Response
    {
        $storage = Storage::disk($disk);
        if ($storage instanceof \Illuminate\Filesystem\AwsS3V3Adapter) {
            $ttl = (int) (config("filesystems.disks.$disk.webx.signed_ttl") ?: 15);
            $url = $storage->temporaryUrl($path, now()->addMinutes($ttl), array_filter([
                'ResponseContentDisposition' => \Symfony\Component\HttpFoundation\HeaderUtils::makeDisposition('attachment', $filename, \Illuminate\Support\Str::ascii($filename) ?: 'document'),
                'ResponseContentType' => $mime,
            ]));

            return redirect()->away($url)->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
        }
        abort_unless($storage->exists($path), 404);

        return $storage->download($path, $filename, array_filter(['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff']));
    }
}
