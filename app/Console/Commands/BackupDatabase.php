<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Sauvegarde de la base de données (PostgreSQL ou MySQL) et des fichiers téléversés.
 *
 * Les archives sont écrites dans storage/app/private/backups (hors racine web),
 * horodatées, compressées, et les plus anciennes sont supprimées.
 * Planifiée chaque nuit dans routes/console.php ; copiez ensuite le dossier
 * vers un stockage externe (voir la documentation).
 */
class BackupDatabase extends Command
{
    protected $signature = 'cemessaf:backup {--keep=14 : Nombre de jours de sauvegardes à conserver} {--without-files : Ne pas archiver les fichiers téléversés}';

    protected $description = 'Sauvegarde la base de données et les fichiers téléversés';

    public function handle(): int
    {
        $dir = storage_path('app/private/backups');
        File::ensureDirectoryExists($dir, 0700);
        $stamp = now()->format('Y-m-d_His');
        $connection = config('database.default');
        $db = config("database.connections.{$connection}");
        $file = "{$dir}/base-{$stamp}.sql.gz";

        $result = match ($db['driver']) {
            'pgsql' => Process::env(['PGPASSWORD' => (string) $db['password']])->timeout(600)->run(sprintf(
                'pg_dump --no-owner --no-privileges -h %s -p %s -U %s %s | gzip > %s',
                escapeshellarg((string) $db['host']), escapeshellarg((string) $db['port']), escapeshellarg((string) $db['username']),
                escapeshellarg((string) $db['database']), escapeshellarg($file)
            )),
            'mysql', 'mariadb' => Process::env(['MYSQL_PWD' => (string) $db['password']])->timeout(600)->run(sprintf(
                'mysqldump --single-transaction --routines --no-tablespaces -h %s -P %s -u %s %s | gzip > %s',
                escapeshellarg((string) $db['host']), escapeshellarg((string) $db['port']), escapeshellarg((string) $db['username']),
                escapeshellarg((string) $db['database']), escapeshellarg($file)
            )),
            'sqlite' => Process::run(sprintf('gzip -c %s > %s', escapeshellarg((string) $db['database']), escapeshellarg($file))),
            default => null,
        };

        if (! $result || $result->failed() || ! File::exists($file) || File::size($file) < 100) {
            File::delete($file);
            $this->error('Échec de la sauvegarde de la base : '.($result?->errorOutput() ?: 'pilote non pris en charge'));

            return self::FAILURE;
        }
        File::chmod($file, 0600);
        $this->info('Base sauvegardée : '.$file);

        if (! $this->option('without-files')) {
            $archive = "{$dir}/fichiers-{$stamp}.tar.gz";
            $files = Process::timeout(1200)->run(sprintf('tar -czf %s -C %s public private/documents 2>/dev/null || tar -czf %s -C %s public',
                escapeshellarg($archive), escapeshellarg(storage_path('app')), escapeshellarg($archive), escapeshellarg(storage_path('app'))));
            if ($files->successful()) {
                File::chmod($archive, 0600);
                $this->info('Fichiers sauvegardés : '.$archive);
            }
        }

        $limit = now()->subDays((int) $this->option('keep'))->getTimestamp();
        foreach (File::files($dir) as $old) {
            if ($old->getMTime() < $limit) {
                File::delete($old->getPathname());
            }
        }

        return self::SUCCESS;
    }
}
