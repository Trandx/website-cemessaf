<?php

/*
| Pages du site proposées comme destinations dans l'éditeur de menus
| (Site web › Navigation). route => [libellé, motifs de route « actifs »].
*/
return [
    'routes' => [
        'home' => ['Accueil', ['home']],
        'institution.index' => ['Présentation de l’organisation', ['institution.*']],
        'activities.index' => ['Activités et réalisations', ['activities.*']],
        'services.index' => ['Services', ['services.*']],
        'sites.index' => ['Nos centres', ['sites.*']],
        'news.index' => ['Actualités', ['news.*']],
        'events.index' => ['Événements', ['events.*']],
        'gallery.index' => ['Galerie photo', ['gallery.*']],
        'videos.index' => ['Vidéos', ['videos.*']],
        'contact' => ['Contact', ['contact']],
        'appointments.create' => ['Prise de rendez-vous', ['appointments.*']],
    ],

    'locations' => [
        'header' => 'Menu principal (en-tête)',
        'footer' => 'Liens du pied de page',
    ],

    // Menus par défaut (identiques au site avant l'éditeur de menus).
    'defaults' => [
        'header' => [
            ['label' => 'Le CEMESSAF', 'type' => 'route', 'route' => 'institution.index', 'children' => [
                ['label' => 'Présentation', 'type' => 'route', 'route' => 'institution.index', 'icon' => 'building-2'],
                ['label' => 'Pages institutionnelles', 'type' => 'auto_pages'],
                ['label' => 'Activités et réalisations', 'type' => 'route', 'route' => 'activities.index', 'icon' => 'heart-pulse'],
            ]],
            ['label' => 'Services', 'type' => 'route', 'route' => 'services.index'],
            ['label' => 'Nos centres', 'type' => 'route', 'route' => 'sites.index'],
            ['label' => 'Actualités', 'type' => 'route', 'route' => 'news.index', 'children' => [
                ['label' => 'Actualités', 'type' => 'route', 'route' => 'news.index', 'icon' => 'newspaper'],
                ['label' => 'Événements', 'type' => 'route', 'route' => 'events.index', 'icon' => 'calendar-days'],
            ]],
            ['label' => 'Médiathèque', 'type' => 'route', 'route' => 'gallery.index', 'children' => [
                ['label' => 'Galerie photo', 'type' => 'route', 'route' => 'gallery.index', 'icon' => 'images'],
                ['label' => 'Vidéos', 'type' => 'route', 'route' => 'videos.index', 'icon' => 'monitor-play'],
            ]],
            ['label' => 'Contact', 'type' => 'route', 'route' => 'contact'],
        ],
        'footer' => [
            ['label' => 'Le CEMESSAF', 'type' => 'route', 'route' => 'institution.index'],
            ['label' => 'Services', 'type' => 'route', 'route' => 'services.index'],
            ['label' => 'Nos centres', 'type' => 'route', 'route' => 'sites.index'],
            ['label' => 'Actualités', 'type' => 'route', 'route' => 'news.index'],
            ['label' => 'Événements', 'type' => 'route', 'route' => 'events.index'],
            ['label' => 'Galerie', 'type' => 'route', 'route' => 'gallery.index'],
            ['label' => 'Vidéos', 'type' => 'route', 'route' => 'videos.index'],
            ['label' => 'Contact', 'type' => 'route', 'route' => 'contact'],
        ],
    ],
];
