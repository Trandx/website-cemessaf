<?php

namespace App\Support;

/**
 * Catalogue des sections de la page d'accueil.
 *
 * - Les sections « catalogue » sont uniques : on peut les masquer, pas les dupliquer.
 * - Les blocs de texte sont libres : on peut en ajouter autant que nécessaire.
 * - `limit` : nombre d'éléments affichés [défaut, min, max] ; null si sans objet.
 */
final class HomeLayout
{
    public const TYPES = [
        'hero' => ['label' => 'Bandeau d’accueil', 'icon' => 'house', 'title' => 'Notre souci, c’est votre santé.', 'description' => 'Titre principal, présentation, boutons de rendez-vous et numéros des centres.', 'limit' => null, 'lead' => true],
        'slides' => ['label' => 'Carrousel « À la une »', 'icon' => 'layers', 'title' => 'À la une', 'description' => 'Diapositives gérées dans Médias › Carrousels.', 'limit' => null, 'lead' => false],
        'specialties' => ['label' => 'Présentation et spécialités', 'icon' => 'stethoscope', 'title' => 'Deux spécialités, dans deux villes', 'description' => 'Extrait de la page de présentation et services publiés.', 'limit' => [6, 2, 12], 'lead' => true],
        'sites' => ['label' => 'Nos centres', 'icon' => 'map-pin', 'title' => 'Nos centres', 'description' => 'Adresse, téléphones et horaires de chaque implantation active.', 'limit' => null, 'lead' => true],
        'news' => ['label' => 'Actualités', 'icon' => 'newspaper', 'title' => 'Actualités', 'description' => 'Dernières actualités publiées, en carrousel.', 'limit' => [6, 3, 12], 'lead' => true],
        'events' => ['label' => 'Événements à venir', 'icon' => 'calendar-days', 'title' => 'Événements à venir', 'description' => 'Prochains événements publiés.', 'limit' => [3, 1, 9], 'lead' => true],
        'activities' => ['label' => 'Activités et réalisations', 'icon' => 'heart-pulse', 'title' => 'Activités et réalisations', 'description' => 'Activités publiées, en carrousel.', 'limit' => [9, 3, 12], 'lead' => true],
        'videos' => ['label' => 'Vidéos', 'icon' => 'monitor-play', 'title' => 'En vidéo', 'description' => 'Vidéo mise en avant et vidéos récentes.', 'limit' => [4, 2, 6], 'lead' => false],
        'gallery' => ['label' => 'Galerie photo', 'icon' => 'images', 'title' => 'Galerie', 'description' => 'Dernières photos des albums publiés.', 'limit' => [8, 4, 12], 'lead' => true],
        'appointment' => ['label' => 'Appel à prendre rendez-vous', 'icon' => 'calendar-check', 'title' => 'Prendre rendez-vous est gratuit', 'description' => 'Boutons de demande en ligne, d’appel et de contact.', 'limit' => null, 'lead' => true],
        'text' => ['label' => 'Bloc de texte', 'icon' => 'pilcrow', 'title' => null, 'description' => 'Texte libre (Markdown) avec un bouton facultatif.', 'limit' => null, 'lead' => true],
    ];

    /** Types que l'on peut ajouter plusieurs fois et supprimer. */
    public const REPEATABLE = ['text'];

    public const TEXT_STYLES = ['plain' => 'Fond blanc', 'muted' => 'Fond gris clair', 'primary' => 'Fond de couleur douce', 'inverse' => 'Fond sombre'];

    public const DEFAULT_LEADS = [
        'sites' => 'Choisissez le centre le plus proche : chacun propose l’ophtalmologie et les soins bucco-dentaires.',
        'appointment' => 'Demandez un rendez-vous en ligne, ou appelez directement le centre de votre choix.',
    ];

    /** Ordre initial (identique à la page d'accueil d'origine). */
    public static function defaultRows(): array
    {
        $order = ['hero', 'slides', 'specialties', 'sites', 'news', 'events', 'activities', 'videos', 'gallery', 'appointment'];

        return array_map(fn ($type, $i) => ['type' => $type, 'is_visible' => true, 'sort_order' => $i + 1], $order, array_keys($order));
    }

    public static function label(string $type): string
    {
        return self::TYPES[$type]['label'] ?? $type;
    }

    public static function isRepeatable(string $type): bool
    {
        return in_array($type, self::REPEATABLE, true);
    }

    /** @return array{0:int,1:int,2:int}|null */
    public static function limits(string $type): ?array
    {
        return self::TYPES[$type]['limit'] ?? null;
    }
}
