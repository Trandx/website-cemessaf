<?php

namespace App\Support;

/**
 * Modules activables (CMS › Extensions et intégrations). Un module désactivé
 * disparaît du site public sans perte de données : ses contenus et son
 * historique restent consultables dans l'administration.
 */
final class Modules
{
    /** clé => [libellé, icône, description, effet quand désactivé] */
    public const ALL = [
        'appointments' => ['Prise de rendez-vous en ligne', 'calendar-check', 'Formulaire de demande, suivi par référence, boutons « Prendre rendez-vous ».', 'Pages publiques de rendez-vous indisponibles et boutons masqués ; les demandes reçues restent dans l’administration.'],
        'social' => ['Diffusion sur les réseaux sociaux', 'share-2', 'Publication des événements sur les comptes connectés (Intégrations).', 'Aucune nouvelle diffusion ; l’historique reste consultable.'],
        'contact_widget' => ['Bouton de contact flottant', 'message-circle', 'Bouton présent sur toutes les pages publiques, avec les profils de contact.', 'Bouton masqué ; les profils restent affichés sur la page Contact.'],
        'public_splash' => ['Écran d’ouverture du site', 'sparkles', 'Animation du logo à la première visite (une fois par session).', 'Le site s’affiche directement.'],
    ];

    public static function enabled(string $module): bool
    {
        return isset(self::ALL[$module]) && Settings::bool('module_'.$module);
    }

    /** @return array<string, string> valeurs par défaut (tous activés) */
    public static function defaults(): array
    {
        return collect(self::ALL)->keys()->mapWithKeys(fn ($k) => ['module_'.$k => '1'])->all();
    }
}
