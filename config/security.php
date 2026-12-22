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

    /*
    | Content Security Policy — sources autorisées par directive.
    | Construite par App\Support\ContentSecurityPolicy, qui ajoute :
    |  - les domaines saisis dans l'administration (Site web › Sécurité) ;
    |  - les origines des disques distants actifs (RustFS, S3, CDN) pour img-src et media-src.
    | Variables CSP_EXTRA_* : listes séparées par des virgules (ex. stockage externe).
    */
    'csp' => [
        'frame' => [
            'https://www.youtube-nocookie.com',
            'https://www.openstreetmap.org',
            ...array_filter(explode(',', (string) env('CSP_EXTRA_FRAME', ''))),
        ],
        'img' => [
            "'self'",
            'data:',
            'blob:',
            'https://i.ytimg.com',
            env('APP_URL'), // Nécessaire pour les URL absolues générées par Laravel
            ...array_filter(explode(',', (string) env('CSP_EXTRA_IMG', ''))), // ex. https://votre-bucket-s3-ou-cdn.com
        ],
        'media' => [
            "'self'",
            'blob:',
            env('APP_URL'),
            ...array_filter(explode(',', (string) env('CSP_EXTRA_MEDIA', ''))),
        ],
        'connect' => [
            "'self'",
            ...array_filter(explode(',', (string) env('CSP_EXTRA_CONNECT', ''))),
        ],
        'font' => ["'self'"],
    ],
];
