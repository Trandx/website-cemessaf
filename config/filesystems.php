<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // RustFS (ou tout stockage compatible S3) défini par variables d'environnement.
        // Recommandé : configurer les espaces dans l'administration (CMS › Stockage).
        // Aucune ACL n'est envoyée (pas d'option « visibility ») : l'accès public se règle
        // par la politique du bucket ou le CDN (docs/STOCKAGE.md).
        // Espace public :
        'rustfs' => [
            'driver' => 's3',
            'key' => env('RUSTFS_ACCESS_KEY'),
            'secret' => env('RUSTFS_SECRET_KEY'),
            'region' => env('RUSTFS_REGION', 'us-east-1'),
            'bucket' => env('RUSTFS_BUCKET'),
            'endpoint' => env('RUSTFS_ENDPOINT'),
            'url' => env('RUSTFS_CDN_URL') ?: env('RUSTFS_PUBLIC_URL'),
            'root' => env('RUSTFS_ROOT'),
            'use_path_style_endpoint' => (bool) env('RUSTFS_PATH_STYLE', true),
            'retain_visibility' => false,
            'throw' => true,
            'report' => false,
            'http' => ['connect_timeout' => 5, 'timeout' => 120],
            'webx' => ['label' => 'RustFS public (.env)', 'url_mode' => 'public', 'public_url' => env('RUSTFS_PUBLIC_URL'), 'cdn_url' => env('RUSTFS_CDN_URL')],
        ],

        // Espace privé : même serveur et même compte par défaut (aucune duplication),
        // bucket distinct ou même bucket avec un autre préfixe. Activé si RUSTFS_PRIVATE_BUCKET
        // ou RUSTFS_PRIVATE_ROOT est renseigné.
        'rustfs-private' => [
            'driver' => 's3',
            'key' => env('RUSTFS_PRIVATE_ACCESS_KEY', env('RUSTFS_ACCESS_KEY')),
            'secret' => env('RUSTFS_PRIVATE_SECRET_KEY', env('RUSTFS_SECRET_KEY')),
            'region' => env('RUSTFS_PRIVATE_REGION', env('RUSTFS_REGION', 'us-east-1')),
            'bucket' => env('RUSTFS_PRIVATE_BUCKET', env('RUSTFS_PRIVATE_ROOT') ? env('RUSTFS_BUCKET') : null),
            'endpoint' => env('RUSTFS_PRIVATE_ENDPOINT', env('RUSTFS_ENDPOINT')),
            'url' => null,
            'root' => env('RUSTFS_PRIVATE_ROOT'),
            'use_path_style_endpoint' => (bool) env('RUSTFS_PATH_STYLE', true),
            'retain_visibility' => false,
            'throw' => true,
            'report' => false,
            'http' => ['connect_timeout' => 5, 'timeout' => 120],
            'webx' => ['label' => 'RustFS privé (.env)', 'url_mode' => 'signed', 'signed_ttl' => (int) env('RUSTFS_SIGNED_TTL', 15)],
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
