<?php

/*
|--------------------------------------------------------------------------
| Médiathèque et références aux fichiers
|--------------------------------------------------------------------------
*/

return [
    // Colonnes qui contiennent un chemin de média (égalité stricte).
    'path_columns' => [
        ['pages', 'cover_path'],
        ['posts', 'cover_path'],
        ['services', 'cover_path'],
        ['sites', 'image_path'],
        ['slides', 'image_path'],
        ['videos', 'poster_path'],
        ['photos', 'path'],
        ['media_items', 'path'],
    ],

    // Textes Markdown pouvant contenir l'URL d'un média (recherche par contenu).
    'text_columns' => [
        ['pages', 'body'],
        ['posts', 'body'],
        ['posts', 'event_participation'],
        ['services', 'body'],
        ['services', 'extra_info'],
        ['sites', 'description'],
        ['albums', 'description'],
        ['videos', 'description'],
        ['categories', 'description'],
        ['home_sections', 'body'],
        ['settings', 'value'],
        ['themes', 'logos'],
    ],

    // Libellés affichés dans la médiathèque pour indiquer où un média est utilisé.
    'labels' => [
        'pages' => 'Page', 'posts' => 'Actualité ou événement', 'services' => 'Service ou activité', 'sites' => 'Implantation',
        'slides' => 'Carrousel', 'videos' => 'Vidéo', 'photos' => 'Album photo', 'media_items' => 'Galerie d’un contenu',
        'albums' => 'Album photo', 'categories' => 'Catégorie', 'home_sections' => 'Page d’accueil', 'settings' => 'Paramètres', 'themes' => 'Thème',
    ],

    // Fichiers non image acceptés dans la médiathèque (type MIME réel => extension).
    'file_mimes' => [
        'application/pdf' => 'pdf',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'audio/mpeg' => 'mp3',
        'image/svg+xml' => 'svg',
        'application/zip' => 'zip',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
    ],

    'max_upload_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 51200),
    'per_page' => 40,
];
