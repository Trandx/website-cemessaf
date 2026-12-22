<?php

/*
|--------------------------------------------------------------------------
| Réseaux sociaux et intégrations (Web-X)
|--------------------------------------------------------------------------
| Chaque plateforme est servie par un connecteur indépendant qui implémente
| App\Services\Social\Contracts\SocialConnector. Pour ajouter une plateforme :
| créer la classe, puis la déclarer ici. Aucune autre modification n'est requise.
*/

return [
    'connectors' => [
        'facebook' => App\Services\Social\Connectors\FacebookConnector::class,
        'instagram' => App\Services\Social\Connectors\InstagramConnector::class,
        'linkedin' => App\Services\Social\Connectors\LinkedInConnector::class,
        'telegram' => App\Services\Social\Connectors\TelegramConnector::class,
        'x' => App\Services\Social\Connectors\XConnector::class,
        'whatsapp' => App\Services\Social\Connectors\WhatsAppConnector::class,
        'youtube' => App\Services\Social\Connectors\YouTubeConnector::class,
        'tiktok' => App\Services\Social\Connectors\TikTokShareConnector::class,
        'other' => App\Services\Social\Connectors\GenericShareConnector::class,
    ],

    // Versions d'API (à mettre à jour selon le calendrier de dépréciation de chaque plateforme).
    'meta' => ['graph_version' => env('META_GRAPH_VERSION', 'v23.0')],
    'linkedin' => ['api_version' => env('LINKEDIN_API_VERSION', '202510')],

    // Appels par minute et par plateforme (limitation côté Web-X, en plus des quotas des API).
    'rate_limits' => [
        'default' => 20,
        'x' => 10,
        'youtube' => 4,
        'whatsapp' => 60,
    ],

    // Relances automatiques en cas d'erreur temporaire (secondes entre les tentatives).
    'retry_backoff' => [60, 300, 900],
    'max_attempts' => 4,

    // Délai d'alerte avant expiration d'un jeton qui ne peut pas être renouvelé automatiquement.
    'expiry_warning_days' => 7,

    // Délai maximal des requêtes HTTP vers les API (secondes) ; l'envoi de vidéos dispose d'un délai propre.
    'http_timeout' => 20,
    'upload_timeout' => 600,
];
