<?php

namespace App\Enums;

/**
 * Cycle de vie d'un contenu.
 *  - Brouillon : en préparation, invisible ;
 *  - Programmé : publié automatiquement à sa date (tâche content:publish-scheduled) ;
 *  - Publié    : visible sur le site ;
 *  - Archivé   : retiré du site mais conservé.
 */
enum ContentStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Scheduled => 'Programmé',
            self::Published => 'Publié',
            self::Archived => 'Archivé',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => '',
            self::Scheduled => 'badge-warning',
            self::Published => 'badge-success',
            self::Archived => 'badge-info',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Draft => 'pencil',
            self::Scheduled => 'clock',
            self::Published => 'circle-check',
            self::Archived => 'archive',
        };
    }

    /**
     * Choix proposés dans les formulaires. « Programmé » est déduit
     * automatiquement d'une date de publication future.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Draft->value => self::Draft->label(),
            self::Published->value => 'Publié (ou programmé si la date est future)',
            self::Archived->value => self::Archived->label(),
        ];
    }
}
