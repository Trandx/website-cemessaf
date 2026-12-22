<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Connectors\Concerns\UsesMetaGraph;
use App\Services\Social\Data\ConnectionResult;
use App\Services\Social\Data\PublishResult;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\Exceptions\PublishException;
use App\Services\Social\Exceptions\TemporaryPublishException;
use App\Services\Social\Exceptions\TokenExpiredException;
use App\Services\Social\TextFormatter;

/**
 * WhatsApp Business — API Cloud de Meta.
 *
 * WhatsApp ne permet PAS de publier librement sur un « mur » ou une chaîne par API.
 * Web-X diffuse donc l'événement sous forme de MESSAGE MODÈLE (template) préalablement
 * approuvé par Meta, envoyé aux seuls numéros ayant donné leur accord (opt-in).
 * Sans destinataires, utilisez le partage assisté (lien wa.me) proposé dans la fiche de l'événement.
 *
 * Modèle attendu (exemple, langue fr) — corps : « Nouvel événement : {{1}}. Date : {{2}}. Détails : {{3}} ».
 */
class WhatsAppConnector extends AbstractConnector
{
    use UsesMetaGraph;

    public function platform(): string { return 'whatsapp'; }

    public function label(): string { return 'WhatsApp Business'; }

    public function icon(): string { return 'message-circle'; }

    public function capabilities(): string
    {
        return 'Envoie un message modèle approuvé par Meta aux abonnés ayant donné leur accord (pas de publication publique possible).';
    }

    public function accountField(): array
    {
        return ['label' => 'Identifiant du numéro de téléphone (Phone number ID)', 'hint' => 'WhatsApp Manager › Configuration de l’API.', 'required' => true];
    }

    public function credentialFields(): array
    {
        return [
            'access_token' => ['label' => 'Jeton d’accès permanent (utilisateur système)', 'secret' => true, 'required' => true, 'hint' => 'Autorisation whatsapp_business_messaging.'],
            'app_secret' => ['label' => 'Clé secrète de l’application', 'secret' => true, 'required' => false, 'hint' => 'Vérifie la signature X-Hub-Signature-256 des webhooks.'],
            'verify_token' => ['label' => 'Jeton de vérification du webhook', 'secret' => true, 'required' => false, 'hint' => 'Valeur libre, à saisir aussi dans la configuration du webhook chez Meta.'],
        ];
    }

    public function settingFields(): array
    {
        return [
            'template_name' => ['label' => 'Nom du modèle approuvé', 'type' => 'text', 'hint' => 'Modèle à 3 variables : titre, date, lien.', 'default' => 'nouvel_evenement'],
            'template_language' => ['label' => 'Langue du modèle', 'type' => 'text', 'default' => 'fr'],
            'recipients' => ['label' => 'Destinataires abonnés (opt-in)', 'type' => 'textarea', 'hint' => 'Un numéro international par ligne (ex. 237677000000). Uniquement des personnes ayant accepté de recevoir ces messages.'],
        ];
    }

    public function maxLength(): int { return 1024; }

    /** @return list<string> */
    private function recipients(SocialIntegration $i): array
    {
        $lines = preg_split('/[\r\n,;]+/', (string) $i->setting('recipients'));

        return array_values(array_unique(array_filter(array_map(fn ($n) => preg_replace('/\D/', '', $n), $lines), fn ($n) => strlen($n) >= 8)));
    }

    public function test(SocialIntegration $i): ConnectionResult
    {
        return $this->guardTest($i, function () use ($i) {
            $number = $this->send($i, fn () => $this->http()->get($this->graph($this->account($i)), [
                'fields' => 'display_phone_number,verified_name', 'access_token' => $this->credential($i, 'access_token'),
            ]));
            $name = trim($number->json('verified_name').' ('.$number->json('display_phone_number').')');

            return ConnectionResult::success("Numéro WhatsApp Business « {$name} » accessible. ".count($this->recipients($i)).' destinataire(s) abonné(s).', $name);
        });
    }

    public function publish(SocialIntegration $i, SocialPayload $p): PublishResult
    {
        $recipients = $this->recipients($i);
        if ($recipients === []) {
            throw new PublishException('Aucun destinataire abonné : ajoutez des numéros ayant donné leur accord, ou utilisez le partage assisté WhatsApp.');
        }
        $token = $this->credential($i, 'access_token');
        $url = $this->graph($this->account($i).'/messages');
        $params = [
            ['type' => 'text', 'text' => TextFormatter::whatsappParam($p->title, 120)],
            ['type' => 'text', 'text' => TextFormatter::whatsappParam($p->dateLine() ?? 'à consulter en ligne', 120)],
            ['type' => 'text', 'text' => $p->url],
        ];

        $sent = [];
        $errors = [];
        foreach ($recipients as $to) {
            try {
                $response = $this->send($i, fn () => $this->http()->withToken($token)->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'template',
                    'template' => [
                        'name' => $i->setting('template_name', 'nouvel_evenement'),
                        'language' => ['code' => $i->setting('template_language', 'fr')],
                        'components' => [['type' => 'body', 'parameters' => $params]],
                    ],
                ]));
                $sent[] = $response->json('messages.0.id');
            } catch (TokenExpiredException|TemporaryPublishException $e) {
                if ($sent === []) {
                    throw $e; // rien n'est parti : relance de l'ensemble
                }
                $errors[] = '…'.substr($to, -4).' : '.$e->getMessage();
            } catch (PublishException $e) {
                $errors[] = '…'.substr($to, -4).' : '.$e->getMessage();
            }
        }

        if ($sent === []) {
            throw new PublishException('Aucun message envoyé. '.implode(' ; ', array_slice($errors, 0, 3)));
        }
        $message = count($sent).' message(s) WhatsApp envoyé(s) sur '.count($recipients).'.';

        return new PublishResult($sent[0], null, $errors ? $message.' Échecs : '.implode(' ; ', array_slice($errors, 0, 3)) : $message, false, ['message_ids' => $sent, 'failed' => count($errors)]);
    }

    /** Lien de partage assisté (aucune API) : ouvre WhatsApp avec le texte prérempli. */
    public static function shareLink(SocialPayload $p): string
    {
        return 'https://wa.me/?text='.rawurlencode(TextFormatter::fit($p, 1000));
    }

    public function revoke(SocialIntegration $i): string
    {
        return 'Les jetons d’utilisateur système se révoquent dans Meta Business Manager › Utilisateurs système.';
    }
}
