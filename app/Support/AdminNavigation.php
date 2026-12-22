<?php

namespace App\Support;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Organisation unique des paramètres de l'administration, en deux espaces :
 *  - « Site web » : ce qui change le site public ;
 *  - « CMS » : le fonctionnement interne de la plateforme.
 * Source de vérité de la barre latérale, de la page Paramètres et du fil d'Ariane :
 * chaque réglage a un seul emplacement principal (pas de doublon).
 */
final class AdminNavigation
{
    public const SPACES = [
        'site' => ['label' => 'Site web', 'icon' => 'globe', 'tone' => 'site', 'description' => 'Ce qui influence la présentation et le fonctionnement du site public.', 'settings_group' => 'Réglages du site'],
        'cms' => ['label' => 'CMS', 'icon' => 'server-cog', 'tone' => 'cms', 'description' => 'Administration, technique et fonctionnement interne de la plateforme.', 'settings_group' => null],
    ];

    /**
     * Contenus gérés au quotidien, rangés dans l'espace « Site web » de la barre latérale.
     * [groupe => [clé => [libellé, icône, route, paramètres, permission|null]]]
     */
    public const CONTENT = [
        'Contenus' => [
            'pages' => ['Pages', 'file-text', 'admin.pages.index', [], null],
            'news' => ['Actualités', 'newspaper', 'admin.posts.index', [], null],
            'events' => ['Événements', 'calendar-days', 'admin.posts.index', ['type' => 'event'], null],
            'services' => ['Services', 'briefcase-medical', 'admin.services.index', [], null],
            'activities' => ['Activités', 'activity', 'admin.services.index', ['kind' => 'activity'], null],
            'sites' => ['Implantations', 'map-pin', 'admin.sites.index', [], null],
            'categories' => ['Catégories', 'tag', 'admin.categories.index', [], null],
        ],
        'Médias' => [
            'albums' => ['Galerie photo', 'image', 'admin.albums.index', [], null],
            'videos' => ['Vidéos', 'video', 'admin.videos.index', [], null],
            'slides' => ['Carrousels', 'gallery-horizontal', 'admin.slides.index', [], null],
        ],
        'Communication' => [
            'appointments' => ['Rendez-vous', 'calendar-check', 'admin.appointments.index', [], 'appointments.manage'],
            'social' => ['Diffusions sociales', 'share-2', 'admin.social.history', [], 'social.publish'],
            'messages' => ['Messages', 'message-square', 'admin.messages.index', [], 'messages.manage'],
        ],
    ];

    /**
     * [clé => [libellé, icône, route, paramètres, permission, description, motifs de route actifs]]
     */
    public static function entries(string $space): array
    {
        return match ($space) {
            'site' => [
                'general' => ['Général', 'sliders-horizontal', 'admin.site.settings', ['section' => 'general'], 'settings.manage', 'Nom du site, description, langue, fuseau horaire, liens sociaux.', ['admin.site.settings:general', 'admin.settings.edit']],
                'appearance' => ['Apparence', 'palette', 'admin.customization.edit', [], 'theme.manage', 'Thème : couleurs, typographie, composants, modes clair et sombre.', ['admin.customization.*']],
                'identity' => ['Identité visuelle', 'fingerprint', 'admin.site.identity.edit', [], 'theme.manage', 'Logos, favicon, image de partage, nom de l’organisation, slogan, ressources.', ['admin.site.identity.*']],
                'seo' => ['SEO', 'search', 'admin.site.settings', ['section' => 'seo'], 'settings.manage', 'Métadonnées par défaut, indexation, partage sur les réseaux sociaux.', ['admin.site.settings:seo']],
                'pages' => ['Page d’accueil', 'layout-template', 'admin.home.edit', [], 'structure.manage', 'Composition de la page d’accueil et éléments structurels.', ['admin.home.*']],
                'navigation' => ['Navigation', 'compass', 'admin.site.navigation.edit', [], 'structure.manage', 'Menus du site : en-tête et pied de page.', ['admin.site.navigation.*']],
                'media' => ['Médias', 'image', 'admin.site.settings', ['section' => 'media'], 'settings.manage', 'Qualité et limites des images publiées sur le site.', ['admin.site.settings:media']],
                'integrations' => ['Intégrations', 'plug', 'admin.integrations.index', [], 'integrations.manage', 'Réseaux sociaux et services externes connectés au site.', ['admin.integrations.*', 'admin.social.*']],
                'contacts' => ['Contacts et rendez-vous', 'square-user', 'admin.contacts.index', [], 'contacts.manage', 'Profils de contact, bouton de contact, prise de rendez-vous.', ['admin.contacts.*', 'admin.appointment-settings.*']],
                'security' => ['Sécurité', 'shield', 'admin.site.settings', ['section' => 'security'], 'settings.manage', 'Domaines autorisés (CSP), protection des formulaires publics.', ['admin.site.settings:security']],
            ],
            'cms' => [
                'general' => ['Général', 'sliders-horizontal', 'admin.cms.settings', ['section' => 'general'], 'settings.manage', 'Configuration globale de l’administration.', ['admin.cms.settings:general']],
                'users' => ['Utilisateurs et rôles', 'users', 'admin.users.index', [], 'users.manage', 'Comptes, rôles et matrice des permissions.', ['admin.users.*', 'admin.permissions.*']],
                'storage' => ['Stockage', 'hard-drive', 'admin.cms.storage.index', [], 'storage.manage', 'Disques locaux et RustFS/S3, disque par défaut, migrations.', ['admin.cms.storage.*']],
                'media' => ['Médiathèque', 'images', 'admin.cms.media.index', [], 'media.view', 'Fichiers centralisés : envoi, dossiers, métadonnées, réutilisation.', ['admin.cms.media.*']],
                'security' => ['Sécurité', 'shield', 'admin.cms.settings', ['section' => 'security'], 'settings.manage', 'Authentification, sessions, mots de passe, journal d’activité.', ['admin.cms.settings:security', 'admin.audit.*']],
                'notifications' => ['Notifications', 'bell', 'admin.notification-settings.edit', [], 'settings.manage', 'Événements signalés, e-mails, destinataires.', ['admin.notification-settings.*']],
                'system' => ['Système', 'cpu', 'admin.cms.system', [], 'system.manage', 'Cache, journaux techniques, files d’attente, maintenance.', ['admin.cms.system*']],
                'extensions' => ['Extensions et intégrations', 'puzzle', 'admin.cms.extensions', [], 'system.manage', 'Activation des modules du CMS et services connectés.', ['admin.cms.extensions*']],
            ],
            default => [],
        };
    }

    /** Entrées visibles par l'utilisateur courant, avec URL et état actif. */
    public static function visible(string $space): array
    {
        $out = [];
        foreach (self::entries($space) as $key => [$label, $icon, $route, $params, $permission, $description, $patterns]) {
            if (! Route::has($route)) {
                continue;
            }
            $out[$key] = [
                'label' => $label, 'icon' => $icon, 'url' => route($route, $params), 'description' => $description,
                'allowed' => Gate::allows($permission), 'active' => self::isActive($patterns),
            ];
        }

        return $out;
    }

    /**
     * Barre latérale : tableau de bord, puis un bloc repliable par espace. Le bloc « Site web »
     * réunit les contenus et les réglages du site ; « CMS » les réglages internes. Le compteur
     * d'un bloc est le nombre de liens qu'il contient pour l'utilisateur courant.
     *
     * @param  array<string, int|array{0: string, 1: int}|null>  $badges  clé de contenu => pastille
     */
    public static function sidebar(array $badges = []): array
    {
        $request = request();
        $postType = optional($request->route('post'))->type ?? $request->query('type');
        $serviceKind = optional($request->route('service'))->kind ?? $request->query('kind');
        $contentActive = [
            'pages' => $request->routeIs('admin.pages.*'),
            'news' => $request->routeIs('admin.posts.*') && $postType !== 'event',
            'events' => $request->routeIs('admin.posts.*') && $postType === 'event',
            'services' => $request->routeIs('admin.services.*') && $serviceKind !== 'activity',
            'activities' => $request->routeIs('admin.services.*') && $serviceKind === 'activity',
            'sites' => $request->routeIs('admin.sites.*'),
            'categories' => $request->routeIs('admin.categories.*'),
            'albums' => $request->routeIs('admin.albums.*'),
            'videos' => $request->routeIs('admin.videos.*'),
            'slides' => $request->routeIs('admin.slides.*'),
            'appointments' => $request->routeIs('admin.appointments.*'),
            'social' => $request->routeIs('admin.social.*'),
            'messages' => $request->routeIs('admin.messages.*'),
        ];

        $blocks = [];
        foreach (self::SPACES as $space => $meta) {
            $hubActive = $request->routeIs('admin.settings.hub') && $request->query('espace', 'site') === $space;
            $groups = [];
            if ($space === 'site') {
                foreach (self::CONTENT as $group => $items) {
                    foreach ($items as $key => [$label, $icon, $route, $params, $permission]) {
                        if (! Route::has($route) || ($permission && ! Gate::allows($permission))) {
                            continue;
                        }
                        $groups[$group][] = ['key' => $key, 'label' => $label, 'icon' => $icon, 'url' => route($route, $params),
                            'active' => $contentActive[$key] ?? false, 'badge' => $badges[$key] ?? null];
                    }
                }
            }
            foreach (self::visible($space) as $key => $entry) {
                if ($entry['allowed']) {
                    // Un lien des contenus déjà actif l'emporte (ex. Diffusions sociales / Intégrations).
                    $groups[$meta['settings_group'] ?? ''][] = ['key' => $key, 'label' => $entry['label'], 'icon' => $entry['icon'], 'url' => $entry['url'],
                        'active' => $entry['active'] && ! in_array(true, $contentActive, true), 'badge' => null];
                }
            }
            if (! $groups) {
                continue;
            }
            $count = 1 + array_sum(array_map('count', $groups));
            $blocks[$space] = $meta + [
                'overview' => ['label' => 'Vue d’ensemble', 'icon' => 'eye', 'url' => route('admin.settings.hub', ['espace' => $space]), 'active' => $hubActive],
                'groups' => $groups,
                'count' => $count,
                'open' => $hubActive || collect($groups)->flatten(1)->contains('active', true),
            ];
        }

        return [
            'dashboard' => ['label' => 'Tableau de bord', 'icon' => 'layout-grid', 'url' => route('admin.dashboard'), 'active' => $request->routeIs('admin.dashboard')],
            'blocks' => $blocks,
        ];
    }

    /** Espace auquel appartient la page courante (pour le fil d'Ariane et la barre latérale). */
    public static function currentSpace(): ?string
    {
        foreach (array_keys(self::SPACES) as $space) {
            foreach (self::entries($space) as $entry) {
                if (self::isActive($entry[6])) {
                    return $space;
                }
            }
        }

        return null;
    }

    /** Motif « route:section » pour les pages génériques de paramètres. */
    private static function isActive(array $patterns): bool
    {
        $request = request();
        foreach ($patterns as $pattern) {
            [$name, $section] = array_pad(explode(':', $pattern, 2), 2, null);
            if ($request->routeIs($name) && ($section === null || $request->route('section') === $section)) {
                return true;
            }
        }

        return false;
    }
}
