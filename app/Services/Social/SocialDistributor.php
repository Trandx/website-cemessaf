<?php

namespace App\Services\Social;

use App\Jobs\PublishToSocialNetwork;
use App\Models\Post;
use App\Models\SocialIntegration;
use App\Models\SocialPublication;
use Illuminate\Support\Facades\DB;

/**
 * Orchestration de la diffusion d'un événement :
 *  - schedule()       enregistre les plateformes choisies (une publication par compte, unique) ;
 *  - dispatchPending() lance les tâches asynchrones quand l'événement est en ligne ;
 *  - retry() / cancel() / markShared() pour le suivi manuel.
 * La contrainte unique (événement, compte) et le contrôle de statut empêchent les doublons.
 */
class SocialDistributor
{
    public function __construct(private ConnectorRegistry $registry) {}

    /**
     * @param  list<int>  $integrationIds
     * @param  array<int|string, string|null>  $messages  texte personnalisé par intégration
     */
    public function schedule(Post $post, array $integrationIds, array $messages = []): void
    {
        if (! \App\Support\Modules::enabled('social')) {
            return;
        }
        DB::transaction(function () use ($post, $integrationIds, $messages) {
            $integrations = SocialIntegration::query()->whereIn('id', $integrationIds)->where('is_active', true)->get();

            foreach ($integrations as $integration) {
                $publication = SocialPublication::query()->firstOrNew(['post_id' => $post->id, 'social_integration_id' => $integration->id]);
                $publication->fill([
                    'platform' => $integration->platform,
                    'integration_name' => $integration->name,
                    'message' => filled($messages[$integration->id] ?? null) ? trim($messages[$integration->id]) : null,
                ]);
                if (! $publication->exists || $publication->status === 'cancelled') {
                    $publication->status = 'pending';
                    $publication->dispatched_at = null;
                    $publication->error = null;
                }
                $publication->save();
            }

            // Plateformes décochées : les diffusions encore en attente sont annulées.
            SocialPublication::query()->where('post_id', $post->id)->where('status', 'pending')
                ->whereNotIn('social_integration_id', $integrations->pluck('id'))
                ->update(['status' => 'cancelled']);
        });
    }

    /** Déclenche les diffusions en attente d'un événement publié (idempotent). */
    public function dispatchPending(Post $post): int
    {
        if (! $post->isPublished() || ! \App\Support\Modules::enabled('social')) {
            return 0;
        }
        $count = 0;
        $pending = SocialPublication::query()->where('post_id', $post->id)->where('status', 'pending')->whereNull('dispatched_at')->with('integration')->get();

        foreach ($pending as $publication) {
            $claimed = SocialPublication::query()->whereKey($publication->id)->whereNull('dispatched_at')->update(['dispatched_at' => now()]);
            if (! $claimed) {
                continue; // déjà prise en charge par un autre processus
            }
            PublishToSocialNetwork::dispatch($publication->id)->afterCommit();
            $count++;
        }

        return $count;
    }

    public function retry(SocialPublication $publication): void
    {
        $publication->update(['status' => 'pending', 'error' => null, 'dispatched_at' => null]);
        $publication->logs()->create(['attempt' => $publication->attempts, 'status' => 'pending', 'message' => 'Relance manuelle.']);
        $this->dispatchPending($publication->post);
    }

    public function cancel(SocialPublication $publication): void
    {
        $publication->update(['status' => 'cancelled']);
        $publication->logs()->create(['attempt' => $publication->attempts, 'status' => 'cancelled', 'message' => 'Diffusion annulée.']);
    }

    /** Partage assisté terminé par l'administrateur. */
    public function markShared(SocialPublication $publication, ?string $externalUrl = null): void
    {
        $publication->update(['status' => 'published', 'published_at' => now(), 'external_url' => $externalUrl ?: $publication->external_url, 'meta' => array_merge($publication->meta ?? [], ['manual' => false])]);
        $publication->logs()->create(['attempt' => $publication->attempts, 'status' => 'published', 'message' => 'Partage manuel confirmé.']);
    }

    /** Aperçu du texte adapté pour une plateforme. */
    public function preview(Post $post, SocialIntegration $integration, ?string $custom = null): string
    {
        return $integration->connector()->format(Data\SocialPayload::fromPost($post, $custom));
    }
}
