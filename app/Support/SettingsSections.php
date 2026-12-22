<?php

namespace App\Support;

use App\Enums\Role;

/**
 * Définition déclarative des pages de paramètres « simples » (clé-valeur).
 * Un même contrôleur générique les affiche, les valide côté serveur et les enregistre.
 * Les pages à l'interface spécifique (apparence, identité, menus, stockage…) ont leur contrôleur.
 */
final class SettingsSections
{
    public static function get(string $space, string $section): ?array
    {
        return self::all()[$space][$section] ?? null;
    }

    public static function all(): array
    {
        $timezones = collect(\DateTimeZone::listIdentifiers())->mapWithKeys(fn ($tz) => [$tz => str_replace('_', ' ', $tz)])->all();

        return [
            'site' => [
                'general' => [
                    'title' => 'Général', 'subtitle' => 'Informations générales du site public.', 'permission' => 'settings.manage',
                    'groups' => [
                        'Site' => [
                            ['site_name', 'text', 'Nom du site', ['required', 'string', 'max:60'], 'Nom court affiché dans l’en-tête et le titre des pages.'],
                            ['site_description', 'textarea', 'Description du site', ['nullable', 'string', 'max:300'], 'Présentation courte : pied de page, données structurées. La description des moteurs de recherche se règle dans SEO.'],
                            ['appointment_note', 'text', 'Mention sur la prise de rendez-vous', ['nullable', 'string', 'max:200'], 'Bandeau supérieur, menu mobile, page Contact.'],
                        ],
                        'Langue et heure' => [
                            ['site_locale', 'select', 'Langue du site', ['required', 'in:fr,en'], 'Attribut lang des pages et format des dates.', ['fr' => 'Français', 'en' => 'English']],
                            ['site_timezone', 'select', 'Fuseau horaire', ['required', 'timezone:all'], 'Affichage des dates et programmation des publications. À définir à l’installation : changer de fuseau décale l’affichage des dates déjà enregistrées.', $timezones],
                        ],
                        'Liens vers les réseaux sociaux' => [
                            ['youtube_channel_url', 'url', 'Chaîne YouTube', ['nullable', 'url:https', 'max:255', 'regex:#^https://(www\.)?youtube\.com/#'], null],
                            ['facebook_url', 'url', 'Page Facebook', ['nullable', 'url:https', 'max:255', 'regex:#^https://([a-z]+\.)?facebook\.com/#'], null],
                        ],
                    ],
                    'shortcuts' => [['Identité visuelle (nom de l’organisation, slogan, logos)', 'admin.site.identity.edit']],
                ],
                'seo' => [
                    'title' => 'SEO', 'subtitle' => 'Référencement et partage sur les réseaux sociaux.', 'permission' => 'settings.manage',
                    'groups' => [
                        'Métadonnées par défaut' => [
                            ['default_seo_description', 'textarea', 'Description par défaut', ['nullable', 'string', 'max:320'], 'Utilisée quand une page n’a pas sa propre description (150 à 160 caractères conseillés).'],
                            ['seo_title_separator', 'select', 'Séparateur du titre des pages', ['required', 'in:|,—,·,-'], 'Ex. « Contact | CEMESSAF ».', ['|' => 'Barre verticale ( | )', '—' => 'Tiret long ( — )', '·' => 'Point médian ( · )', '-' => 'Tiret ( - )']],
                        ],
                        'Indexation' => [
                            ['seo_indexing', 'toggle', 'Autoriser l’indexation par les moteurs de recherche', ['nullable', 'boolean'], 'Désactivez pendant la préparation d’un site : robots.txt et balise noindex sur toutes les pages.'],
                            ['google_site_verification', 'text', 'Code de vérification Google Search Console', ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_-]+$/'], 'Valeur « content » de la balise google-site-verification.'],
                            ['bing_site_verification', 'text', 'Code de vérification Bing Webmaster', ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_-]+$/'], null],
                        ],
                    ],
                    'shortcuts' => [['Image de partage par défaut (Identité visuelle)', 'admin.site.identity.edit']],
                ],
                'media' => [
                    'title' => 'Médias', 'subtitle' => 'Traitement des images publiées sur le site.', 'permission' => 'settings.manage',
                    'groups' => [
                        'Images' => [
                            ['media_webp_quality', 'number', 'Qualité des images WebP (60 à 95)', ['required', 'integer', 'min:60', 'max:95'], '80 : bon compromis poids / netteté. Concerne les images envoyées après le changement.', ['min' => 60, 'max' => 95]],
                            ['media_image_max_kb', 'number', 'Poids maximal d’une image envoyée (Ko)', ['required', 'integer', 'min:512', 'max:'.config('security.uploads.image_max_kb')], 'Plafonné par la configuration du serveur ('.config('security.uploads.image_max_kb').' Ko).', ['min' => 512, 'max' => config('security.uploads.image_max_kb')]],
                        ],
                    ],
                    'shortcuts' => [['Disque de stockage des médias (CMS › Stockage)', 'admin.cms.storage.index'], ['Médiathèque', 'admin.cms.media.index']],
                ],
                'security' => [
                    'title' => 'Sécurité du site', 'subtitle' => 'Ressources externes autorisées et protection des formulaires publics.', 'permission' => 'settings.manage',
                    'groups' => [
                        'Domaines autorisés (Content Security Policy)' => [
                            ['csp_extra_img', 'origins', 'Images', ['nullable', 'string', 'max:1000'], 'Origines https supplémentaires, une par ligne (ex. https://cdn.exemple.com). Les disques de stockage actifs et l’adresse du site sont déjà autorisés.'],
                            ['csp_extra_media', 'origins', 'Vidéos et sons', ['nullable', 'string', 'max:1000'], null],
                            ['csp_extra_frame', 'origins', 'Contenus intégrés (iframes)', ['nullable', 'string', 'max:1000'], 'YouTube (sans cookie) et OpenStreetMap sont déjà autorisés.'],
                            ['csp_extra_connect', 'origins', 'Connexions des scripts (API)', ['nullable', 'string', 'max:1000'], null],
                        ],
                        'Formulaires publics' => [
                            ['contact_rate_per_minute', 'number', 'Messages de contact par minute et par adresse IP', ['required', 'integer', 'min:1', 'max:20'], null, ['min' => 1, 'max' => 20]],
                            ['appointments_rate_per_minute', 'number', 'Demandes de rendez-vous par minute et par adresse IP', ['required', 'integer', 'min:1', 'max:20'], null, ['min' => 1, 'max' => 20]],
                        ],
                    ],
                ],
            ],
            'cms' => [
                'general' => [
                    'title' => 'Général', 'subtitle' => 'Configuration globale de l’administration.', 'permission' => 'settings.manage',
                    'groups' => [
                        'Administration' => [
                            ['admin_per_page', 'number', 'Éléments par page dans les listes', ['required', 'integer', 'min:10', 'max:100'], null, ['min' => 10, 'max' => 100]],
                            ['admin_splash', 'toggle', 'Animation Web-X à l’ouverture de l’administration', ['nullable', 'boolean'], 'Une fois par session ; toujours désactivée si l’appareil demande de réduire les animations.'],
                            ['cms_alert_email', 'email', 'Adresse des alertes techniques', ['nullable', 'email', 'max:190'], 'Reçoit les alertes de stockage et de maintenance, en plus des administrateurs.'],
                        ],
                    ],
                ],
                'security' => [
                    'title' => 'Sécurité du CMS', 'subtitle' => 'Authentification, sessions et mots de passe de l’administration.', 'permission' => 'settings.manage',
                    'groups' => [
                        'Authentification' => [
                            ['require_2fa_roles', 'checkboxes', 'Double authentification obligatoire pour', ['nullable', 'array'], 'Les comptes concernés sont invités à l’activer avant d’accéder à l’administration.', collect(Role::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()],
                            ['login_attempts', 'number', 'Tentatives de connexion par minute', ['required', 'integer', 'min:3', 'max:20'], 'Au-delà, la connexion est temporairement bloquée (par e-mail et adresse IP).', ['min' => 3, 'max' => 20]],
                            ['password_min_length', 'number', 'Longueur minimale des mots de passe', ['required', 'integer', 'min:12', 'max:64'], 'S’applique aux nouveaux mots de passe.', ['min' => 12, 'max' => 64]],
                        ],
                        'Sessions' => [
                            ['session_lifetime', 'number', 'Déconnexion après inactivité (minutes)', ['required', 'integer', 'min:15', 'max:720'], null, ['min' => 15, 'max' => 720]],
                        ],
                    ],
                    'shortcuts' => [['Journal d’activité', 'admin.audit.index'], ['Permissions par rôle', 'admin.permissions.edit']],
                ],
            ],
        ];
    }

    /** Valeurs par défaut des nouveaux réglages (s'ajoutent à Settings::DEFAULTS). */
    public const DEFAULTS = [
        'site_description' => null,
        'site_locale' => 'fr',
        'site_timezone' => 'Africa/Douala',
        'seo_title_separator' => '|',
        'seo_indexing' => '1',
        'media_webp_quality' => '80',
        'media_image_max_kb' => '8192',
        'contact_rate_per_minute' => '3',
        'appointments_rate_per_minute' => '5',
        'admin_per_page' => '25',
        'admin_splash' => '1',
        'require_2fa_roles' => '[]',
        'login_attempts' => '5',
        'password_min_length' => '12',
        'session_lifetime' => '120',
        'module_appointments' => '1',
        'module_social' => '1',
        'module_contact_widget' => '1',
        'module_public_splash' => '1',
        'public_maintenance' => '0',
    ];
}
