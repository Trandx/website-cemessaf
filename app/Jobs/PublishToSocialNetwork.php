<?php

namespace App\Jobs;

use App\Models\SocialPublication;
use App\Notifications\SocialPublicationFailed;
use App\Notifications\SocialPublicationSucceeded;
use App\Notifications\IntegrationAlert;
use App\Services\AuditLogger;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\Exceptions\PublishException;
use App\Services\Social\Exceptions\TemporaryPublishException;
use App\Services\Social\Exceptions\TokenExpiredException;
use App\Services\Social\Redactor;
use App\Support\Notifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Diffusion d'un événement sur UNE plateforme, hors du cycle de la requête HTTP.
 *  - unique par publication (pas de double envoi) ;
 *  - limité en débit par plateforme (config social.rate_limits) ;
 *  - relances automatiques espacées pour les erreurs temporaires ;
 *  - jeton expiré : l'intégration passe en « expirée » et les administrateurs sont alertés.
 */
class PublishToSocialNetwork implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $timeout = 900;

    public function __construct(public int $publicationId)
    {
        $this->tries = (int) config('social.max_attempts', 4);
        $this->onQueue('social');
    }

    public function uniqueId(): string
    {
        return 'social-publication-'.$this->publicationId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return config('social.retry_backoff', [60, 300, 900]);
    }

    public function middleware(): array
    {
        return [new RateLimited('social-publish')];
    }

    public function platform(): string
    {
        return (string) SocialPublication::query()->whereKey($this->publicationId)->value('platform');
    }

    public function handle(AuditLogger $audit): void
    {
        $publication = SocialPublication::query()->with('post', 'integration')->find($this->publicationId);
        if (! $publication || ! $this->claimable($publication)) {
            return; // rien à faire : déjà publiée, annulée, en échec ou en cours ailleurs
        }
        $integration = $publication->integration;
        if (! $integration || ! $integration->is_active) {
            $this->finish($publication, 'failed', 'L’intégration a été supprimée ou désactivée.');

            return;
        }

        // Réservation atomique : seule une exécution peut passer de « en attente » à « en cours »
        // (protège d'un double envoi si la même tâche était reprise par un second worker).
        $claimed = SocialPublication::query()->whereKey($publication->id)
            ->where(fn ($q) => $q->where('status', 'pending')->orWhere(fn ($q) => $q->where('status', 'processing')->where('last_attempt_at', '<', $this->staleBefore())))
            ->update(['status' => 'processing', 'attempts' => $publication->attempts + 1, 'last_attempt_at' => now()]);
        if (! $claimed) {
            return;
        }
        $publication->refresh();

        try {
            $result = $integration->connector()->publish($integration, SocialPayload::fromPost($publication->post, $publication->message));
        } catch (TokenExpiredException $e) {
            $integration->forceFill(['status' => 'expired', 'last_error' => Redactor::clean($e->getMessage(), $integration->secretValues())])->save();
            $this->finish($publication, 'failed', $e->getMessage(), $e->httpStatus);
            Notifier::send('integrations', new IntegrationAlert($integration, 'expired', $e->getMessage()));
            Notifier::send('social', new SocialPublicationFailed($publication));

            return;
        } catch (TemporaryPublishException $e) {
            $this->log($publication, 'failed', $e->getMessage(), $e->httpStatus);
            if ($this->attempts() < $this->tries) {
                $publication->update(['status' => 'pending', 'error' => Redactor::clean($e->getMessage(), $integration->secretValues())]);
                $this->release($e->retryAfter ?? ($this->backoff()[$this->attempts() - 1] ?? 900));

                return;
            }
            $this->finish($publication, 'failed', $e->getMessage().' (abandon après '.$this->tries.' tentatives)', $e->httpStatus);
            Notifier::send('social', new SocialPublicationFailed($publication));

            return;
        } catch (PublishException $e) {
            $this->finish($publication, 'failed', $e->getMessage(), $e->httpStatus);
            Notifier::send('social', new SocialPublicationFailed($publication));

            return;
        }

        if ($result->manual) {
            $publication->update(['status' => 'pending', 'external_url' => $result->externalUrl, 'meta' => ['manual' => true], 'error' => null]);
            $this->log($publication, 'pending', $result->message);

            return;
        }

        $publication->update([
            'status' => 'published', 'published_at' => now(), 'external_id' => $result->externalId,
            'external_url' => $result->externalUrl, 'error' => null, 'meta' => $result->meta ?: null,
        ]);
        $this->log($publication, 'published', $result->message);
        $integration->forceFill(['status' => 'connected', 'last_error' => null])->save();
        $audit->log('social.published', "Diffusion de « {$publication->post->title} » sur {$publication->integration_name}", $publication->post, ['platform' => $publication->platform], null);
        Notifier::send('social', new SocialPublicationSucceeded($publication));
    }

    /** En attente, ou « en cours » abandonnée (worker interrompu au-delà du délai maximal). */
    private function claimable(SocialPublication $publication): bool
    {
        return $publication->status === 'pending'
            || ($publication->status === 'processing' && $publication->last_attempt_at?->lt($this->staleBefore()));
    }

    private function staleBefore(): \Carbon\CarbonInterface
    {
        return now()->subSeconds($this->timeout + 60);
    }

    /** Échec non rattrapé (exception inattendue, délai dépassé). */
    public function failed(?Throwable $e): void
    {
        $publication = SocialPublication::query()->find($this->publicationId);
        if ($publication && $publication->status !== 'published') {
            $secrets = $publication->integration?->secretValues() ?? [];
            $this->finish($publication, 'failed', 'Erreur inattendue : '.Redactor::clean($e?->getMessage(), $secrets));
            Notifier::send('social', new SocialPublicationFailed($publication));
        }
    }

    private function finish(SocialPublication $publication, string $status, string $message, ?int $http = null): void
    {
        $clean = Redactor::clean($message, $publication->integration?->secretValues() ?? []);
        $publication->update(['status' => $status, 'error' => $status === 'failed' ? $clean : null]);
        $this->log($publication, $status, $clean, $http);
    }

    private function log(SocialPublication $publication, string $status, string $message, ?int $http = null): void
    {
        $clean = Redactor::clean($message, $publication->integration?->secretValues() ?? []);
        $publication->logs()->create(['attempt' => $publication->attempts, 'status' => $status, 'message' => $clean, 'http_status' => $http]);
        Log::channel('social')->info("[{$publication->platform}] publication #{$publication->id} : {$status}", ['message' => $clean]);
    }
}
