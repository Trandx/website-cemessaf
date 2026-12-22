<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\MediaFile;
use App\Services\Storage\MigrationIssue;
use App\Services\Storage\ObjectProbe;
use App\Services\Storage\StorageDiagnostics;
use App\Services\Storage\StorageManager;
use App\Support\ContentSecurityPolicy;
use App\Support\Settings;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FileAttributes;
use Throwable;

/**
 * Migration des fichiers d'un disque vers un autre (ex. stockage local → RustFS).
 *
 * - contrôle préalable des disques (configuration, réseau, identifiants, bucket, permissions) :
 *   une erreur de configuration est signalée une fois, et non comme un échec par fichier ;
 * - parcours récursif paresseux : mémoire constante quel que soit le volume ;
 * - chemins relatifs conservés à l'identique ; répertoires créés au besoin sur un disque local
 *   (sur S3/RustFS les « dossiers » ne sont que des préfixes de clés : rien à créer) ;
 * - état de la cible déterminé sans confondre « absent » et « vérification impossible » (ObjectProbe) ;
 * - intégrité : SHA-256 de la source, déposé en métadonnée et comparé ; ETag utilisé comme MD5
 *   seulement s'il en est un (pas pour un envoi multipart) ; sinon relecture ; à défaut,
 *   le fichier est signalé « intégrité non vérifiée » ;
 * - simulation (--dry-run) sans aucune écriture ; journal en base et reprise après interruption.
 */
class MigrateStorage extends Command
{
    protected $signature = 'storage:migrate
        {--from=* : Disque(s) source (par défaut : public et local)}
        {--to= : Disque cible (ex. rustfs)}
        {--path= : Limiter à un sous-dossier (ex. media/2026)}
        {--dry-run : Simulation : analyse la source et la cible sans rien écrire}
        {--verify=checksum : Vérification : checksum (SHA-256) ou size (taille seule)}
        {--fresh : Ignorer le journal des migrations précédentes}
        {--force : Remplacer les fichiers déjà présents sur la cible mais différents}
        {--switch : Une fois tout migré sans erreur, faire de la cible l’espace par défaut}';

    protected $description = 'Transfère les fichiers d’un stockage vers un autre (local → RustFS/S3), avec simulation, reprise et vérification d’intégrité';

    private const IGNORED = ['.gitignore', '.gitkeep', '.DS_Store'];

    /** Erreurs identiques consécutives au-delà desquelles on arrête : le problème n'est pas propre aux fichiers. */
    private const SYSTEMIC_LIMIT = 5;

    private const EMPTY_STATS = [
        'scanned' => 0, 'transfer' => 0, 'already' => 0, 'different' => 0, 'ignored' => 0, 'anomalies' => 0,
        'bytes' => 0, 'verified' => 0, 'unverified' => 0,
    ];

    private array $stats = self::EMPTY_STATS;

    /** @var list<array{0: string, 1: string}> */
    private array $anomalies = [];

    /** @var list<string> */
    private array $unverified = [];

    private ?string $lastCategory = null;

    private int $streak = 0;

    public function handle(StorageManager $storage): int
    {
        // L'instance peut être réutilisée (Artisan::call) : état remis à zéro à chaque exécution.
        [$this->stats, $this->anomalies, $this->unverified, $this->lastCategory, $this->streak] = [self::EMPTY_STATS, [], [], null, 0];
        $to = (string) $this->option('to');
        $sources = $this->option('from') ?: ['public', 'local'];
        $verify = $this->option('verify') === 'size' ? 'size' : 'checksum';
        $dry = (bool) $this->option('dry-run');

        // 1. Disques déclarés et cohérents.
        if (! $to || ! config("filesystems.disks.$to")) {
            $this->error("Disque cible « {$to} » inconnu. Disques disponibles : ".implode(', ', array_keys($storage->available())).'.');

            return self::INVALID;
        }
        foreach ($sources as $from) {
            if (! config("filesystems.disks.$from") || $from === $to) {
                $this->error("Disque source invalide : « {$from} ».");

                return self::INVALID;
            }
        }
        // Les fichiers privés ne doivent jamais aboutir sur un espace à URL publiques.
        $private = array_filter($sources, fn ($d) => $storage->isPrivate($d));
        if ($private && ! $storage->isPrivate($to)) {
            $this->error('Les fichiers privés de « '.implode(', ', $private)." » ne peuvent pas être copiés vers « {$to} », espace public. "
                .'Migrez-les vers un espace privé (URL signées), ou limitez la source : --from=public.');

            return self::INVALID;
        }

        // 2. Contrôle préalable : disques initialisables, source lisible, cible joignable et autorisée.
        $target = $this->preflightTarget($storage, $to, $dry);
        if (! $target) {
            return self::FAILURE;
        }

        $started = microtime(true);
        $this->info(($dry ? '[SIMULATION — aucune écriture] ' : '').'Migration vers « '.$storage->label($to)." » — vérification : {$verify}");

        foreach ($sources as $from) {
            $this->line('');
            $this->info('Source : '.$storage->label($from));
            try {
                $source = Storage::disk($from);
                $listing = $source->getDriver()->listContents(trim((string) $this->option('path'), '/'), true);
                foreach ($listing as $item) {
                    if (! $item instanceof FileAttributes) {
                        continue;
                    }
                    $this->stats['scanned']++;
                    $this->processFile($from, $to, $source, $target, $item, $verify, $dry);
                    if ($this->streak >= self::SYSTEMIC_LIMIT) {
                        $this->error("Arrêt : {$this->streak} erreurs identiques de suite ({$this->lastCategory}). Le problème vient de la configuration, pas des fichiers : corrigez-le (CMS › Stockage › Tester), puis relancez.");
                        break 2;
                    }
                    if ($this->stats['scanned'] % 200 === 0) {
                        $this->line(sprintf('  … %d fichiers examinés', $this->stats['scanned']));
                    }
                }
            } catch (Throwable $e) {
                $this->error('Source « '.$from.' » illisible : '.StorageManager::explain($e, config("filesystems.disks.$from", [])));

                return self::FAILURE;
            }
        }

        $this->summary(microtime(true) - $started, $dry, $verify);

        if ($this->option('switch') && ! $dry) {
            $this->switchDefaults($storage, $sources, $to);
        }

        return $this->stats['anomalies'] > 0 || $this->streak >= self::SYSTEMIC_LIMIT ? self::FAILURE : self::SUCCESS;
    }

    /**
     * La cible doit être utilisable avant d'examiner le moindre fichier.
     * Simulation : contrôles en lecture seule. Migration réelle : diagnostic complet
     * (écriture, relecture et suppression d'un fichier témoin, exposition d'un espace privé).
     */
    private function preflightTarget(StorageManager $storage, string $to, bool $dry): ?Filesystem
    {
        try {
            $target = Storage::disk($to);
        } catch (Throwable $e) {
            $this->error("Disque cible « {$to} » mal configuré : ".$e->getMessage());

            return null;
        }
        if (! $target instanceof AwsS3V3Adapter) {
            return $target; // disque local : racine et sous-répertoires créés à l'écriture
        }

        $config = config("filesystems.disks.$to");
        if ($dry) {
            $prefix = trim((string) ($config['root'] ?? ''), '/');
            try {
                $target->getClient()->listObjectsV2(['Bucket' => $config['bucket'], 'Prefix' => $prefix !== '' ? $prefix.'/' : '', 'MaxKeys' => 1]);
                $this->line('<fg=green>✓</> Cible joignable : bucket « '.$config['bucket'].' » accessible en lecture (s3:ListBucket).');
                $this->line('  Écriture non testée en simulation : elle le sera au début de la migration réelle.');
            } catch (Throwable $e) {
                $diag = app(StorageDiagnostics::class);
                [$category] = $diag->classify($e, 's3:ListBucket', (string) $config['bucket']);
                $this->error('Cible inutilisable ('.StorageDiagnostics::CATEGORIES[$category].') : '.$diag->explain($e, 's3:ListBucket', (string) $config['bucket']));

                return null;
            }

            return $target;
        }

        $result = $storage->diagnose($config);
        foreach ($result['steps'] as $step) {
            $mark = ['ok' => '<fg=green>✓</>', 'warn' => '<fg=yellow>!</>', 'fail' => '<fg=red>✗</>'][$step['status']];
            $this->line("{$mark} {$step['label']} — {$step['message']}");
        }
        if (! $result['ok']) {
            $this->error('Migration annulée : la cible n’est pas utilisable. Aucun fichier n’a été transféré.');

            return null;
        }

        return $target;
    }

    private function processFile(string $from, string $to, Filesystem $source, Filesystem $target, FileAttributes $item, string $verify, bool $dry): void
    {
        $path = $item->path();
        if (in_array(basename($path), self::IGNORED, true) || str_contains($path, '.webx-probe/')) {
            $this->stats['ignored']++;

            return;
        }

        try {
            $size = (int) ($item->fileSize() ?? $source->size($path));
            $entry = $this->option('fresh') ? null : DB::table('storage_migration_items')
                ->where(['source_disk' => $from, 'target_disk' => $to, 'path' => $path])->first();

            $state = ObjectProbe::inspect($target, $path);
            if ($state['state'] === ObjectProbe::UNKNOWN) {
                throw new MigrationIssue('état de la cible inconnu — '.$state['error'], $state['category'] ?? 'configuration');
            }

            // Reprise : déjà migré et vérifié, toujours présent avec la même taille.
            if ($entry && $entry->status === 'migrated' && $state['state'] === ObjectProbe::PRESENT && $state['size'] === $size) {
                $this->stats['already']++;
                $this->stats['verified']++;
                $this->resetStreak();

                return;
            }

            if ($state['state'] === ObjectProbe::PRESENT) {
                $this->handlePresent($from, $to, $source, $target, $path, $size, $state, $verify, $dry);

                return;
            }

            // Absent de la cible : à transférer.
            if ($dry) {
                $this->assertReadable($source, $path);
                $this->stats['transfer']++;
                $this->stats['bytes'] += $size;
                $this->line("  → {$path} (".$this->human($size).')', null, 'v');
                $this->resetStreak();

                return;
            }
            $this->transfer($from, $to, $source, $target, $path, $size, $verify);
        } catch (Throwable $e) {
            $this->anomaly($from, $to, $path, (int) $item->fileSize(), $e, $dry);
        }
    }

    /** Fichier déjà présent sur la cible : identique, différent, ou intégrité non vérifiable. */
    private function handlePresent(string $from, string $to, Filesystem $source, Filesystem $target, string $path, int $size, array $state, string $verify, bool $dry): void
    {
        $identical = $state['size'] === $size;
        $proof = $identical ? 'taille' : null;
        if ($identical && $verify === 'checksum') {
            [$sha, $md5] = $this->hashes($source, $path);
            $proof = match (true) {
                $state['sha256'] !== null => $state['sha256'] === $sha ? 'sha256' : false,
                $state['md5'] !== null && $state['md5'] === $md5 => 'md5',
                default => $this->rehash($target, $path, $sha),
            };
            $identical = $proof !== false;
        }

        if (! $identical) {
            $this->stats['different']++;
            if ($dry || ! $this->option('force')) {
                throw new MigrationIssue('un fichier différent existe déjà sur la cible ('.($state['size'] !== $size ? 'taille '.$this->human((int) $state['size']).' au lieu de '.$this->human($size) : 'contenu différent').')'.($dry ? ' : il serait remplacé avec --force.' : ' : utilisez --force pour le remplacer.'), 'contenu');
            }
            $this->stats['different']--;
            $this->transfer($from, $to, $source, $target, $path, $size, $verify);

            return;
        }

        $this->stats['already']++;
        $this->resetStreak();
        if ($proof === null) {
            $this->stats['unverified']++;
            $this->unverified[] = $path;
            $this->journal($from, $to, $path, $size, null, 'unverified', 'Présent sur la cible ; contenu non vérifiable (pas de SHA-256, ETag multipart, relecture refusée).', $dry);
        } else {
            $this->stats['verified']++;
            $this->journal($from, $to, $path, $size, null, 'skipped', 'Déjà présent et identique ('.$proof.')', $dry);
        }
    }

    private function transfer(string $from, string $to, Filesystem $source, Filesystem $target, string $path, int $size, string $verify): void
    {
        [$sha, $md5] = $verify === 'checksum' ? $this->hashes($source, $path) : [null, null];

        // Disque local : création des répertoires intermédiaires (S3 : préfixes virtuels, rien à créer).
        if (! $target instanceof AwsS3V3Adapter && ($dir = dirname($path)) !== '.' && ! $target->directoryExists($dir)) {
            $target->makeDirectory($dir);
        }

        $stream = $source->readStream($path);
        if (! is_resource($stream)) {
            throw new MigrationIssue('lecture impossible sur la source.', 'source');
        }
        try {
            $options = array_filter([
                'mimetype' => rescue(fn () => $source->mimeType($path), null, false) ?: null,
                'Metadata' => $sha ? ['sha256' => $sha] : null,
            ]);
            $target->writeStream($path, $stream, $options);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        // Vérification sur la cible.
        $state = ObjectProbe::inspect($target, $path);
        if ($state['state'] !== ObjectProbe::PRESENT || $state['size'] !== $size) {
            throw new MigrationIssue('vérification après transfert : '.($state['state'] === ObjectProbe::PRESENT ? 'taille différente' : 'fichier introuvable').'.', 'contenu');
        }
        $proof = 'taille';
        if ($verify === 'checksum') {
            $proof = match (true) {
                $state['sha256'] !== null && $state['sha256'] === $sha && $state['md5'] !== null && $state['md5'] === $md5 => 'sha256+md5',
                $state['md5'] !== null && $state['md5'] === $md5 => 'md5',
                default => $this->rehash($target, $path, $sha), // ETag multipart, chiffré, ou disque local : relecture
            };
            if ($proof === false) {
                throw new MigrationIssue('somme SHA-256 différente après transfert.', 'contenu');
            }
        }

        $this->stats['transfer']++;
        $this->stats['bytes'] += $size;
        $this->resetStreak();
        if ($proof === null) {
            $this->stats['unverified']++;
            $this->unverified[] = $path;
            $this->journal($from, $to, $path, $size, $sha, 'unverified', 'Transféré ; intégrité non vérifiable (relecture refusée et ETag non exploitable).', false);
        } else {
            $this->stats['verified']++;
            $this->journal($from, $to, $path, $size, $sha, 'migrated', null, false);
        }
        Log::channel('storage')->info('Fichier migré', ['from' => $from, 'to' => $to, 'path' => $path, 'size' => $size, 'sha256' => $sha, 'verification' => $proof]);
    }

    /**
     * Relecture de la cible et comparaison SHA-256. Renvoie 'relecture', false (différent)
     * ou null si la relecture n'est pas permise (intégrité non vérifiable, sans échec).
     */
    private function rehash(Filesystem $target, string $path, ?string $sha): string|false|null
    {
        if ($sha === null) {
            return null;
        }
        try {
            return $this->hashes($target, $path)[0] === $sha ? 'relecture' : false;
        } catch (Throwable) {
            return null;
        }
    }

    /** SHA-256 et MD5 calculés en un seul passage, en flux (mémoire constante). */
    private function hashes(Filesystem $disk, string $path): array
    {
        $stream = $disk->readStream($path);
        if (! is_resource($stream)) {
            throw new MigrationIssue('lecture impossible pour le calcul de l’empreinte.', 'source');
        }
        $sha = hash_init('sha256');
        $md5 = hash_init('md5');
        try {
            while (! feof($stream)) {
                $chunk = fread($stream, 1 << 20);
                if ($chunk === false) {
                    throw new MigrationIssue('lecture interrompue.', 'source');
                }
                hash_update($sha, $chunk);
                hash_update($md5, $chunk);
            }
        } finally {
            fclose($stream);
        }

        return [hash_final($sha), hash_final($md5)];
    }

    /** Simulation : la source doit être lisible (sans tout relire). */
    private function assertReadable(Filesystem $source, string $path): void
    {
        $stream = $source->readStream($path);
        if (! is_resource($stream)) {
            throw new MigrationIssue('fichier source illisible.', 'source');
        }
        fclose($stream);
    }

    private function anomaly(string $from, string $to, string $path, int $size, Throwable $e, bool $dry): void
    {
        $category = $e instanceof MigrationIssue ? $e->category : (app(StorageDiagnostics::class)->classify($e)[0]);
        $message = $e instanceof MigrationIssue ? $e->getMessage() : StorageManager::explain($e, config("filesystems.disks.$to", []));
        $message = mb_substr($message, 0, 480);

        $this->stats['anomalies']++;
        $this->anomalies[] = [$path, $message];
        // Une erreur de réseau, d'identifiants ou de permission qui se répète ne vient pas du fichier.
        $systemic = in_array($category, ['reseau', 'identifiants', 'iam', 'configuration', 'bucket'], true);
        $this->streak = $systemic && $category === $this->lastCategory ? $this->streak + 1 : ($systemic ? 1 : 0);
        $this->lastCategory = $category;

        $this->journal($from, $to, $path, $size, null, 'failed', $message, $dry);
        Log::channel('storage')->warning('Anomalie de migration', ['from' => $from, 'to' => $to, 'path' => $path, 'category' => $category, 'error' => $message, 'dry_run' => $dry]);
        $this->warn("  ✗ {$path} : {$message}");
    }

    private function resetStreak(): void
    {
        $this->streak = 0;
        $this->lastCategory = null;
    }

    private function journal(string $from, string $to, string $path, int $size, ?string $checksum, string $status, ?string $error, bool $dry): void
    {
        if ($dry) {
            return; // simulation : aucune écriture, pas même dans le journal
        }
        DB::table('storage_migration_items')->upsert(
            [['source_disk' => $from, 'target_disk' => $to, 'path' => $path, 'size' => $size, 'checksum' => $checksum, 'status' => $status, 'error' => $error, 'created_at' => now(), 'updated_at' => now()]],
            ['source_disk', 'target_disk', 'path'],
            ['size', 'checksum', 'status', 'error', 'updated_at'],
        );
    }

    private function summary(float $seconds, bool $dry, string $verify): void
    {
        $s = $this->stats;
        $this->line('');
        $this->info($dry ? 'Bilan de la simulation (aucun fichier écrit, déplacé ni supprimé)' : 'Bilan de la migration');
        $this->table(['Indicateur', 'Valeur'], [
            ['Fichiers détectés', $s['scanned']],
            [$dry ? 'À transférer' : 'Transférés', $s['transfer']],
            ['Déjà présents (identiques)', $s['already']],
            ['Différents sur la cible', $s['different'].($dry && $s['different'] ? ' (remplacés avec --force)' : '')],
            ['Ignorés (fichiers techniques)', $s['ignored']],
            ['Anomalies', $s['anomalies']],
            [$dry ? 'Taille à transférer' : 'Taille transférée', $this->human($s['bytes'])],
            ['Intégrité vérifiée', $verify === 'size' ? $s['verified'].' (taille seule)' : $s['verified']],
            ['Intégrité non vérifiable', $s['unverified']],
            ['Durée / mémoire max', gmdate('H:i:s', (int) $seconds).' / '.$this->human(memory_get_peak_usage(true))],
        ]);
        $this->line(sprintf('Bilan : %d détectés, %d %s, %d déjà présents, %d différents, %d ignorés, %d anomalies, %s, %d non vérifiables.',
            $s['scanned'], $s['transfer'], $dry ? 'à transférer' : 'transférés', $s['already'], $s['different'], $s['ignored'], $s['anomalies'], $this->human($s['bytes']), $s['unverified']));
        foreach (array_slice($this->anomalies, 0, 20) as [$path, $message]) {
            $this->error("  {$path} : {$message}");
        }
        if (count($this->anomalies) > 20) {
            $this->error('  … et '.(count($this->anomalies) - 20).' autre(s) anomalie(s) : voir storage/logs/storage-*.log');
        }
        if ($this->unverified) {
            $this->warn('Intégrité non vérifiable pour '.count($this->unverified).' fichier(s) (ex. '.implode(', ', array_slice($this->unverified, 0, 3)).') : accordez s3:GetObject au compte pour permettre la relecture.');
        }
        if (! $dry && $s['anomalies'] > 0) {
            $this->warn('Relancez la même commande : seuls les fichiers non migrés seront traités.');
        }
        Log::channel('storage')->info($dry ? 'Bilan de simulation' : 'Bilan de migration', $s + ['seconds' => round($seconds, 1)]);
    }

    /** Bascule de l'espace par défaut et de l'index une fois la migration complète. */
    private function switchDefaults(StorageManager $storage, array $sources, string $to): void
    {
        if ($this->stats['anomalies'] > 0 || $this->streak >= self::SYSTEMIC_LIMIT) {
            $this->warn('Bascule non effectuée : des fichiers n’ont pas été migrés.');

            return;
        }
        $updates = [];
        $targetPrivate = $storage->isPrivate($to);
        $mediaSources = array_values(array_filter($sources, fn ($d) => ! $storage->isPrivate($d)));
        $docSources = array_values(array_filter($sources, fn ($d) => $storage->isPrivate($d)));
        if ($mediaSources && ! $targetPrivate) {
            $updates['storage_media_disk'] = $to;
            MediaFile::query()->whereIn('disk', $mediaSources)->update(['disk' => $to]);
        }
        if ($docSources && $targetPrivate) {
            $updates['storage_documents_disk'] = $to;
            Document::query()->whereIn('disk', $docSources)->update(['disk' => $to]);
        }
        if ($updates) {
            Settings::put($updates);
            $storage->flush();
            ContentSecurityPolicy::flush();
            $this->info('Disques par défaut mis à jour : '.implode(', ', array_map(fn ($k, $v) => "$k = $v", array_keys($updates), $updates)).'. Les fichiers sources sont conservés : supprimez-les après contrôle du site.');
        }
    }

    private function human(int $bytes): string
    {
        $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
        $i = 0;
        $v = (float) $bytes;
        while ($v >= 1024 && $i < 4) {
            $v /= 1024;
            $i++;
        }

        return number_format($v, $i ? 1 : 0, ',', ' ').' '.$units[$i];
    }
}

