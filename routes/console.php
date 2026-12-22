<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tâches planifiées. En production, ajoutez à la crontab du serveur :
|   * * * * * cd /chemin/vers/cemessaf && php artisan schedule:run >> /dev/null 2>&1
*/

// Sauvegarde quotidienne de la base et des fichiers (conservation : 14 jours).
Schedule::command('cemessaf:backup --keep=14')->dailyAt('02:30')->withoutOverlapping()->onOneServer();

// Publication des contenus programmés (et diffusion sociale des événements).
Schedule::command('content:publish-scheduled')->everyMinute()->withoutOverlapping();

// Renouvellement des jetons des réseaux sociaux et alertes d'expiration.
Schedule::command('social:refresh-tokens')->hourly()->withoutOverlapping();

// Purge des jetons de réinitialisation de mot de passe expirés.
Schedule::command('auth:clear-resets')->daily();

// Témoin de fonctionnement du planificateur (CMS › Système).
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::forever('scheduler.heartbeat', now()->toIso8601String()))->everyMinute()->name('scheduler-heartbeat');
