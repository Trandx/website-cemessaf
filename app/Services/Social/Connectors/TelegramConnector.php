<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Data\ConnectionResult;
use App\Services\Social\Data\PublishResult;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\Exceptions\TemporaryPublishException;
use App\Services\Social\TextFormatter;
use Illuminate\Http\Client\Response;

/**
 * Canal ou groupe Telegram — API Bot : sendPhoto (légende ≤ 1024) ou sendMessage (≤ 4096).
 * Le bot doit être administrateur du canal.
 */
class TelegramConnector extends AbstractConnector
{
    public function platform(): string { return 'telegram'; }

    public function label(): string { return 'Telegram'; }

    public function icon(): string { return 'send'; }

    public function capabilities(): string
    {
        return 'Publie dans un canal ou un groupe Telegram via un bot administrateur : texte, lien et image.';
    }

    public function accountField(): array
    {
        return ['label' => 'Canal ou groupe', 'hint' => '@nomducanal pour un canal public, ou identifiant numérique (-100…) pour un canal privé.', 'required' => true];
    }

    public function credentialFields(): array
    {
        return [
            'bot_token' => ['label' => 'Jeton du bot', 'secret' => true, 'required' => true, 'hint' => 'Fourni par @BotFather (format 123456:ABC…).'],
            'webhook_secret' => ['label' => 'Secret du webhook', 'secret' => true, 'required' => false, 'hint' => 'Facultatif : vérifie l’en-tête X-Telegram-Bot-Api-Secret-Token des notifications reçues.'],
        ];
    }

    public function maxLength(): int { return 4096; }

    private function api(SocialIntegration $i, string $method): string
    {
        return 'https://api.telegram.org/bot'.$this->credential($i, 'bot_token').'/'.$method;
    }

    public function test(SocialIntegration $i): ConnectionResult
    {
        return $this->guardTest($i, function () use ($i) {
            $bot = $this->send($i, fn () => $this->http()->get($this->api($i, 'getMe')))->json('result.username');
            $chat = $this->send($i, fn () => $this->http()->get($this->api($i, 'getChat'), ['chat_id' => $this->account($i)]))->json('result');
            $name = $chat['title'] ?? $chat['username'] ?? $this->account($i);

            return ConnectionResult::success("Le bot @{$bot} accède à « {$name} ».", $name, null, ['chat_username' => $chat['username'] ?? null]);
        });
    }

    public function format(SocialPayload $payload): string
    {
        return TextFormatter::fit($payload, $payload->imageUrl ? 1024 : $this->maxLength());
    }

    public function publish(SocialIntegration $i, SocialPayload $p): PublishResult
    {
        $text = e($this->format($p)); // parse_mode HTML : texte échappé
        $chat = $this->account($i);

        $response = $p->imageUrl
            ? $this->send($i, fn () => $this->http()->post($this->api($i, 'sendPhoto'), ['chat_id' => $chat, 'photo' => $p->imageUrl, 'caption' => $text, 'parse_mode' => 'HTML']))
            : $this->send($i, fn () => $this->http()->post($this->api($i, 'sendMessage'), ['chat_id' => $chat, 'text' => $text, 'parse_mode' => 'HTML', 'link_preview_options' => ['url' => $p->url]]));

        $messageId = (string) $response->json('result.message_id');
        $username = $response->json('result.chat.username') ?? $i->setting('chat_username');

        return new PublishResult($messageId, $username ? "https://t.me/{$username}/{$messageId}" : null, 'Publié sur Telegram.');
    }

    public function revoke(SocialIntegration $i): string
    {
        if ($i->hasCredential('bot_token')) {
            $this->http()->post($this->api($i, 'deleteWebhook'));
        }

        return 'Webhook supprimé. Pour invalider le jeton du bot, utilisez la commande /revoke de @BotFather.';
    }

    protected function errorMessage(Response $response): string
    {
        return (string) ($response->json('description') ?? parent::errorMessage($response));
    }

    protected function fail(SocialIntegration $i, Response $response): never
    {
        if ($response->status() === 429) {
            throw new TemporaryPublishException('Limite Telegram atteinte.', 429, (int) $response->json('parameters.retry_after'));
        }
        parent::fail($i, $response);
    }
}
