<?php

/*
|--------------------------------------------------------------------------
| Permissions de Web-X
|--------------------------------------------------------------------------
| « defaults » = droits accordés à l'installation. Le super administrateur
| modifie ensuite la matrice depuis Paramètres › Sécurité et permissions
| (table role_permissions). Le super administrateur possède toujours tout.
*/

return [
    'groups' => [
        'Contenus' => [
            'content.create' => 'Créer et modifier ses brouillons',
            'content.publish' => 'Modifier tous les contenus, publier, programmer, archiver',
            'content.delete' => 'Supprimer des contenus',
            'structure.manage' => 'Composer la page d’accueil, les menus, les carrousels et les catégories',
        ],
        'Médias' => [
            'media.view' => 'Consulter la médiathèque et réutiliser ses fichiers',
            'media.manage' => 'Envoyer, organiser, renommer et supprimer des fichiers de la médiathèque',
        ],
        'Communication' => [
            'social.publish' => 'Diffuser les événements sur les réseaux sociaux, relancer',
            'appointments.manage' => 'Traiter les demandes de rendez-vous',
            'messages.manage' => 'Lire les messages de contact',
            'contacts.manage' => 'Gérer les profils et canaux de contact',
        ],
        'Configuration sensible' => [
            'integrations.manage' => 'Gérer les intégrations et clés API des réseaux sociaux',
            'theme.manage' => 'Modifier l’apparence (thème) et l’identité visuelle du site',
            'settings.manage' => 'Modifier les paramètres du site (général, SEO, médias, sécurité) et du CMS',
            'storage.manage' => 'Configurer le stockage (disques, RustFS, clés d’accès) et migrer les fichiers',
            'system.manage' => 'Système : cache, maintenance, journaux techniques, modules',
            'sites.manage' => 'Gérer les implantations',
            'users.manage' => 'Gérer les comptes (rôles inférieurs au sien)',
            'audit.view' => 'Consulter le journal d’activité',
        ],
    ],

    'defaults' => [
        'admin' => ['content.create', 'content.publish', 'content.delete', 'structure.manage', 'media.view', 'media.manage', 'storage.manage', 'system.manage', 'social.publish', 'appointments.manage', 'messages.manage', 'contacts.manage', 'integrations.manage', 'theme.manage', 'settings.manage', 'sites.manage', 'users.manage', 'audit.view'],
        'editor' => ['content.create', 'content.publish', 'content.delete', 'structure.manage', 'media.view', 'media.manage', 'social.publish', 'appointments.manage', 'messages.manage'],
        'contributor' => ['content.create', 'media.view'],
    ],
];
