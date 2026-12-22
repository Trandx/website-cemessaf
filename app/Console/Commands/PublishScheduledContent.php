<?php

namespace App\Console\Commands;

use App\Models\Album;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Slide;
use App\Models\Video;
use App\Services\AuditLogger;
use App\Services\Social\SocialDistributor;
use Illuminate\Console\Command;

/**
 * Publie les contenus programmés dont la date est atteinte et déclenche
 * la diffusion sociale des événements. Planifiée chaque minute.
 */
class PublishScheduledContent extends Command
{
    protected $signature = 'content:publish-scheduled';

    protected $description = 'Publie les contenus programmés arrivés à échéance';

    public function handle(SocialDistributor $social, AuditLogger $audit): int
    {
        $count = 0;
        foreach ([Page::class, Post::class, Service::class, Video::class, Slide::class, Album::class] as $class) {
            $class::query()->due()->each(function ($model) use (&$count, $social, $audit) {
                $model->save(); // HasPublication fait passer le statut à « Publié »
                $audit->log('content.auto_published', 'Publication programmée de « '.($model->title ?? '#'.$model->id).' »', $model, [], null);
                if ($model instanceof Post && $model->isEvent()) {
                    $social->dispatchPending($model);
                }
                $count++;
            });
        }
        $this->info("{$count} contenu(s) publié(s).");

        return self::SUCCESS;
    }
}
