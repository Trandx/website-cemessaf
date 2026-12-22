<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Services\IdentityService;
use App\Services\MenuService;
use App\Services\Storage\StorageManager;
use App\Services\ThemeService;
use App\Support\ContentSecurityPolicy;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** CMS › Système : état technique, caches, journaux, tâches en file d'attente, maintenance. */
class SystemController extends Controller
{
    use HandlesContent;

    private const LOG_LINES = 60;

    public function index(): View
    {
        $this->authorize('system.manage');
        $heartbeat = Cache::get('scheduler.heartbeat');

        return view('admin.cms.system.index', [
            'versions' => [
                'Application' => config('app.name').' — environnement '.app()->environment(),
                'PHP' => PHP_VERSION,
                'Laravel' => app()->version(),
                'Base de données' => DB::connection()->getDriverName().' '.$this->dbVersion(),
                'Cache / sessions / file d’attente' => config('cache.default').' / '.config('session.driver').' / '.config('queue.default'),
                'Fuseau horaire' => config('app.timezone'),
            ],
            'debug' => (bool) config('app.debug'),
            'scheduler' => $heartbeat ? Carbon::parse($heartbeat) : null,
            'pendingJobs' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : null,
            'failedJobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->latest('failed_at')->limit(10)->get(['id', 'uuid', 'queue', 'failed_at', 'exception']) : collect(),
            'failedCount' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
            'logs' => $this->logs(),
            'maintenance' => Settings::bool('public_maintenance'),
            'diskFree' => @disk_free_space(storage_path()) ?: null,
        ]);
    }

    public function clearCache(): RedirectResponse
    {
        $this->authorize('system.manage');
        // Caches applicatifs (paramètres, menus, thème, identité, CSP, disques) puis vues compilées.
        Settings::flush();
        app(MenuService::class)->flush();
        app(ThemeService::class)->flush();
        app(IdentityService::class)->flush();
        app(StorageManager::class)->flush();
        ContentSecurityPolicy::flush();
        foreach (['nav.sites', 'nav.pages', 'contact.widget', 'sitemap.xml', 'home.sections'] as $key) {
            Cache::forget($key);
        }
        Artisan::call('view:clear');
        $this->audit('system.cache_cleared', 'Caches de l’application vidés');

        return back()->with('success', 'Caches vidés : le site est reconstruit à partir des données enregistrées.');
    }

    public function maintenance(Request $request): RedirectResponse
    {
        $this->authorize('system.manage');
        $on = $request->boolean('enabled');
        Settings::put(['public_maintenance' => $on ? '1' : '0']);
        $this->audit('system.maintenance', $on ? 'Site public mis en maintenance' : 'Fin de la maintenance du site public');

        return back()->with('success', $on
            ? 'Site public en maintenance : les visiteurs voient la page « Maintenance en cours ». Vous continuez à voir le site tant que vous êtes connecté.'
            : 'Le site public est de nouveau accessible.');
    }

    public function retryFailed(): RedirectResponse
    {
        $this->authorize('system.manage');
        Artisan::call('queue:retry', ['id' => ['all']]);
        $this->audit('system.jobs_retried', 'Tâches échouées relancées');

        return back()->with('success', 'Les tâches échouées ont été remises dans la file d’attente.');
    }

    public function flushFailed(): RedirectResponse
    {
        $this->authorize('system.manage');
        Artisan::call('queue:flush');
        $this->audit('system.jobs_flushed', 'Tâches échouées supprimées');

        return back()->with('success', 'Tâches échouées supprimées.');
    }

    private function dbVersion(): string
    {
        try {
            return (string) DB::connection()->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION);
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Dernières entrées du journal applicatif (niveau, date, première ligne du message).
     * Les journaux sont déjà expurgés des secrets (RedactSecrets) ; on n'affiche jamais les traces.
     *
     * @return list<array{time: string, level: string, message: string}>
     */
    private function logs(): array
    {
        $file = collect(File::glob(storage_path('logs/laravel*.log')))->sortByDesc(fn ($f) => filemtime($f))->first();
        if (! $file) {
            return [];
        }
        // Lecture de la fin du fichier seulement (mémoire constante).
        $handle = fopen($file, 'rb');
        $size = filesize($file);
        fseek($handle, max(0, $size - 256 * 1024));
        $chunk = stream_get_contents($handle);
        fclose($handle);

        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T][\d:.+-]+)\] \w+\.(\w+): (.*)$/m', $chunk, $m, PREG_SET_ORDER);
        $entries = array_map(fn ($e) => ['time' => $e[1], 'level' => strtolower($e[2]), 'message' => mb_strimwidth($e[3], 0, 300, '…')], $m);

        return array_reverse(array_slice($entries, -self::LOG_LINES));
    }
}
