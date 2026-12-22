<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Data\ConnectionResult;
use App\Services\Social\Data\PublishResult;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\Exceptions\PublishException;
use App\Services\Social\Exceptions\TemporaryPublishException;
use App\Services\Social\Exceptions\TokenExpiredException;
use App\Services\Social\TextFormatter;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;

/**
 * YouTube — API Data v3. YouTube n'accepte que des VIDÉOS : l'événement est diffusé
 * en téléversant sa vidéo jointe (videos.insert, envoi « resumable ») avec titre et
 * description adaptés. Sans vidéo jointe, la diffusion est refusée avec un message clair.
 * Authentification OAuth 2.0 Google (portée youtube.upload) ; jeton d'accès renouvelé
 * automatiquement avec le refresh_token.
 */
class YouTubeConnector extends AbstractConnector
{
    public function platform(): string { return 'youtube'; }

    public function label(): string { return 'YouTube'; }

    public function icon(): string { return 'circle-play'; }

    public function capabilities(): string
    {
        return 'Téléverse la vidéo jointe à l’événement sur la chaîne, avec titre, description et lien. Sans vidéo, rien n’est publié.';
    }

    public function accountField(): array
    {
        return ['label' => 'Identifiant de la chaîne', 'hint' => 'Facultatif : renseigné lors du test (UC…).', 'required' => false];
    }

    public function credentialFields(): array
    {
        return [
            'client_id' => ['label' => 'Client ID Google OAuth', 'secret' => false, 'required' => true],
            'client_secret' => ['label' => 'Client Secret', 'secret' => true, 'required' => true],
            'refresh_token' => ['label' => 'Jeton de renouvellement', 'secret' => true, 'required' => true, 'hint' => 'Obtenu avec access_type=offline et la portée https://www.googleapis.com/auth/youtube.upload.'],
        ];
    }

    public function settingFields(): array
    {
        return [
            'privacy_status' => ['label' => 'Visibilité des vidéos', 'type' => 'select', 'options' => ['public' => 'Publique', 'unlisted' => 'Non répertoriée', 'private' => 'Privée'], 'default' => 'public'],
        ];
    }

    public function maxLength(): int { return 5000; }

    public function format(SocialPayload $payload): string
    {
        // Les chevrons sont interdits dans les descriptions YouTube.
        return str_replace(['<', '>'], ['‹', '›'], TextFormatter::fit($payload, 5000));
    }

    private function accessToken(SocialIntegration $i): string
    {
        if (! $i->hasCredential('access_token') || ! $i->token_expires_at || $i->token_expires_at->lte(now()->addMinutes(2))) {
            if (! $this->refresh($i)) {
                throw new TokenExpiredException('Renouvellement du jeton Google impossible : vérifiez le Client ID, le Client Secret et le jeton de renouvellement.');
            }
        }

        return $i->credential('access_token');
    }

    public function refresh(SocialIntegration $i): ?bool
    {
        if (! $i->hasCredential('refresh_token') || ! $i->hasCredential('client_id') || ! $i->hasCredential('client_secret')) {
            return false;
        }
        $response = $this->http()->asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'refresh_token', 'refresh_token' => $i->credential('refresh_token'),
            'client_id' => $i->credential('client_id'), 'client_secret' => $i->credential('client_secret'),
        ]);
        if (! $response->successful() || ! $response->json('access_token')) {
            return false;
        }
        $i->mergeCredentials(['access_token' => $response->json('access_token')]);
        $i->token_expires_at = now()->addSeconds((int) $response->json('expires_in', 3600));
        $i->last_refreshed_at = now();
        $i->save();

        return true;
    }

    public function test(SocialIntegration $i): ConnectionResult
    {
        return $this->guardTest($i, function () use ($i) {
            $token = $this->accessToken($i);
            $channel = $this->send($i, fn () => $this->http()->withToken($token)->get('https://www.googleapis.com/youtube/v3/channels', ['part' => 'snippet', 'mine' => 'true']));
            $title = $channel->json('items.0.snippet.title');
            if (! $title) {
                return ConnectionResult::failure('Jeton valide, mais aucune chaîne YouTube n’est associée à ce compte Google.');
            }
            if (blank($i->account_id)) {
                $i->account_id = $channel->json('items.0.id');
            }

            return ConnectionResult::success("Connexion réussie à la chaîne « {$title} ».", $title);
        });
    }

    public function publish(SocialIntegration $i, SocialPayload $p): PublishResult
    {
        $disk = \App\Support\Media::disk();
        if (! $p->videoPath || ! $disk->exists($p->videoPath)) {
            throw new PublishException('YouTube n’accepte que des vidéos : joignez une vidéo (MP4) à l’événement pour le diffuser sur la chaîne.');
        }
        $token = $this->accessToken($i);
        $size = $disk->size($p->videoPath);
        $mime = $p->videoMime ?: 'video/mp4';

        // 1. Ouverture de la session d'envoi
        $session = $this->send($i, fn () => $this->http()->withToken($token)
            ->withHeaders(['X-Upload-Content-Length' => (string) $size, 'X-Upload-Content-Type' => $mime])
            ->post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', [
                'snippet' => [
                    'title' => str_replace(['<', '>'], '', Str::limit($p->title, 100, '')),
                    'description' => $this->format($p),
                    'categoryId' => '22',
                ],
                'status' => ['privacyStatus' => $i->setting('privacy_status', 'public'), 'selfDeclaredMadeForKids' => false],
            ]));
        $uploadUrl = $session->header('Location');
        if (! $uploadUrl) {
            throw new TemporaryPublishException('YouTube n’a pas ouvert de session d’envoi.');
        }

        // 2. Envoi du fichier en flux (sans le charger en mémoire)
        $stream = Utils::streamFor($disk->readStream($p->videoPath)); // local ou S3 : flux sans chargement en mémoire
        $video = $this->send($i, fn () => $this->http(config('social.upload_timeout'))->withToken($token)
            ->withBody($stream, $mime)->put($uploadUrl));
        $id = (string) $video->json('id');

        return new PublishResult($id, "https://www.youtube.com/watch?v={$id}", 'Vidéo publiée sur YouTube.');
    }

    public function revoke(SocialIntegration $i): string
    {
        if (! $i->hasCredential('refresh_token')) {
            return 'Aucun jeton à révoquer.';
        }
        $response = $this->http()->asForm()->post('https://oauth2.googleapis.com/revoke', ['token' => $i->credential('refresh_token')]);

        return $response->successful() ? 'Accès révoqué auprès de Google.' : 'Révocation non confirmée : retirez l’accès depuis myaccount.google.com › Sécurité.';
    }

    protected function isRateLimit(Response $response): bool
    {
        return in_array($response->json('error.errors.0.reason'), ['rateLimitExceeded', 'userRateLimitExceeded', 'quotaExceeded'], true);
    }
}
