<?php

namespace App\Services\Social\Contracts;

use App\Models\SocialIntegration;
use App\Services\Social\Data\ConnectionResult;
use App\Services\Social\Data\PublishResult;
use App\Services\Social\Data\SocialPayload;

/**
 * Interface commune à toutes les plateformes. Pour ajouter un réseau :
 * implémenter cette interface (en général en étendant AbstractConnector)
 * et déclarer la classe dans config/social.php.
 */
interface SocialConnector
{
    /** Identifiant technique (clé dans config/social.php). */
    public function platform(): string;

    public function label(): string;

    /** Icône Lucide et classe de couleur de la plateforme. */
    public function icon(): string;

    /** Description de ce que la plateforme permet réellement (affichée dans l'administration). */
    public function capabilities(): string;

    /** true si la plateforme publie par API ; false pour un partage assisté. */
    public function isAutomatic(): bool;

    /** Libellé et aide du champ « compte / page associé(e) ». @return array{label: string, hint: string, required: bool} */
    public function accountField(): array;

    /** Champs d'authentification. @return array<string, array{label: string, secret: bool, required: bool, hint?: string}> */
    public function credentialFields(): array;

    /** Paramètres non secrets. @return array<string, array{label: string, type: string, hint?: string, options?: array<string,string>, default?: mixed}> */
    public function settingFields(): array;

    /** Longueur maximale du texte publié. */
    public function maxLength(): int;

    /** Texte adapté aux contraintes de la plateforme. */
    public function format(SocialPayload $payload): string;

    public function test(SocialIntegration $integration): ConnectionResult;

    public function publish(SocialIntegration $integration, SocialPayload $payload): PublishResult;

    /** Renouvelle les jetons si la plateforme le permet ; null si non pris en charge. */
    public function refresh(SocialIntegration $integration): ?bool;

    /** Révoque les accès côté plateforme lorsque c'est possible. Retourne un message de compte rendu. */
    public function revoke(SocialIntegration $integration): string;
}
