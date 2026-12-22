<?php

namespace App\Enums;

/**
 * Niveaux d'accès du back-office.
 *
 * Les autorisations effectives sont évaluées côté serveur par les Policies
 * (app/Policies) et les Gates déclarés dans AppServiceProvider.
 */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Editor = 'editor';
    case Contributor = 'contributor';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super administrateur',
            self::Admin => 'Administrateur',
            self::Editor => 'Éditeur de contenu',
            self::Contributor => 'Contributeur',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Accès complet, y compris la gestion des administrateurs.',
            self::Admin => 'Gère les contenus, les implantations, les utilisateurs et les paramètres.',
            self::Editor => 'Crée, modifie, publie et supprime les contenus.',
            self::Contributor => 'Rédige des brouillons ; ne peut ni publier ni supprimer.',
        };
    }

    /** Rang hiérarchique : plus il est élevé, plus le rôle est puissant. */
    public function rank(): int
    {
        return match ($this) {
            self::SuperAdmin => 4,
            self::Admin => 3,
            self::Editor => 2,
            self::Contributor => 1,
        };
    }

    public function atLeast(self $role): bool
    {
        return $this->rank() >= $role->rank();
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
