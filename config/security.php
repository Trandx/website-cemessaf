<?php

/*
|--------------------------------------------------------------------------
| Paramètres de sécurité de l'application CEMESSAF
|--------------------------------------------------------------------------
*/

return [
    // En-tête Strict-Transport-Security (n'activer qu'une fois HTTPS opérationnel).
    'hsts' => (bool) env('SECURITY_HSTS', env('APP_ENV') === 'production'),

    // Imposer l'authentification à deux facteurs aux rôles administrateur et super administrateur.
    'require_2fa_for_admins' => (bool) env('SECURITY_REQUIRE_2FA_FOR_ADMINS', false),

    // Tentatives de connexion par minute (clé : e-mail + IP).
    'login_attempts' => (int) env('SECURITY_LOGIN_ATTEMPTS', 5),

    // Mandataires de confiance (proxy inverse / répartiteur de charge) : liste séparée par des virgules ou *.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Téléversements
    'uploads' => [
        'image_max_kb' => 8192,
        'document_max_kb' => 10240,
        'image_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        // Vidéos téléversées (galerie des contenus, diffusion YouTube) — ajustez aussi upload_max_filesize / post_max_size de PHP.
        'video_max_kb' => (int) env('UPLOAD_VIDEO_MAX_KB', 102400),
        'video_mimes' => ['video/mp4', 'video/webm', 'video/quicktime'],
        // Logos : images matricielles ou SVG (assaini par App\Support\SvgSanitizer).
        'logo_max_kb' => 2048,
    ],

    // Domaines externes autorisés par la Content Security Policy.
    'csp' => [
        'frame' => ['https://www.youtube-nocookie.com', 'https://www.openstreetmap.org'],
        'img' => [
            "'self'",
            'data:',
            'blob:',
            'https://i.ytimg.com',
            env('APP_URL'), // Indispensable si Laravel génère des URL absolues (ex: asset('storage/...'))
            // 'https://votre-bucket-s3-ou-cdn.com', // Décommentez si vous utilisez un stockage externe
        ],
    ],
];