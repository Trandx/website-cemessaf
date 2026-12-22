<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\WebxNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Acheminement des notifications internes.
 *
 * Chaque type de notification est adressé aux utilisateurs actifs disposant de
 * la permission correspondante. La notification apparaît toujours dans le
 * back-office ; l'e-mail est envoyé si le type est activé dans
 * Paramètres › Notifications et si l'utilisateur ne l'a pas désactivé.
 * Des adresses supplémentaires peuvent être ajoutées par type.
 */
final class Notifier
{
    public const TYPES = [
        'appointments' => ['label' => 'Rendez-vous', 'permission' => 'appointments.manage', 'description' => 'Nouvelle demande, confirmation d’un rendez-vous.'],
        'content' => ['label' => 'Publication d’événements', 'permission' => 'content.publish', 'description' => 'Un événement est publié (immédiatement ou à sa date programmée).'],
        'social' => ['label' => 'Diffusions sociales', 'permission' => 'social.publish', 'description' => 'Réussite ou échec d’une diffusion sur un réseau social.'],
        'integrations' => ['label' => 'Intégrations', 'permission' => 'integrations.manage', 'description' => 'Jeton expiré ou bientôt expiré, erreur de connexion à un réseau.'],
    ];

    public static function mailEnabled(string $type): bool
    {
        return Settings::get("notify_{$type}_mail", '1') === '1';
    }

    /** @return list<string> */
    public static function extraEmails(string $type): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) Settings::get("notify_{$type}_emails"))), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
    }

    public static function send(string $type, WebxNotification $notification): void
    {
        $permission = self::TYPES[$type]['permission'];
        $notification->sendMail = self::mailEnabled($type);

        try {
            $users = User::query()->where('is_active', true)->get()->filter(fn (User $u) => Permissions::check($u, $permission));
            Notification::send($users, $notification);

            if ($notification->sendMail && ($extra = self::extraEmails($type))) {
                Notification::route('mail', $extra)->notify($notification);
            }
        } catch (\Throwable $e) {
            // Une notification ne doit jamais faire échouer l'opération qui la déclenche.
            Log::error('Notification non envoyée ('.$type.') : '.$e->getMessage());
        }
    }
}
