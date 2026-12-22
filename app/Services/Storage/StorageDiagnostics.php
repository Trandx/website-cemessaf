<?php

namespace App\Services\Storage;

use App\Services\Social\Redactor;
use Aws\Exception\AwsException;
use Aws\S3\S3Client;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Diagnostic d'un espace de stockage S3, étape par étape, avec les seules permissions
 * de la politique de référence (s3:ListBucket, s3:GetBucketLocation, s3:GetObject,
 * s3:PutObject, s3:DeleteObject). Aucun bucket n'est créé, aucune ACL n'est lue ni écrite.
 *
 * Chaque étape est classée : réseau, identifiants, IAM (permission manquante), bucket,
 * configuration, exposition (accès public). Un échec bloque l'enregistrement ; un
 * avertissement est affiché sans bloquer.
 */
class StorageDiagnostics
{
    public const CATEGORIES = [
        'configuration' => 'Configuration',
        'reseau' => 'Réseau',
        'identifiants' => 'Identifiants',
        'iam' => 'Permissions IAM',
        'bucket' => 'Bucket',
        'exposition' => 'Exposition publique',
    ];

    /** @var list<array{key: string, label: string, status: string, category: string, message: string}> */
    private array $steps = [];

    private array $secrets = [];

    /**
     * @param  array  $client  configuration client (key, secret, region, endpoint, use_path_style_endpoint)
     * @param  string  $mode  « public » ou « signed » (privé)
     * @param  list<string>  $publicBases  URL publique / CDN à contrôler pour un espace public
     * @return array{ok: bool, steps: list<array>, ms: int, region: ?string, message: string}
     */
    public function run(array $client, string $bucket, ?string $prefix, string $mode, array $publicBases = []): array
    {
        $this->steps = [];
        $this->secrets = array_values(array_filter([$client['key'] ?? null, $client['secret'] ?? null]));
        $started = microtime(true);
        $region = null;

        if (! $this->checkConfiguration($client, $bucket, $mode, $publicBases)) {
            return $this->result($started, $region);
        }
        $s3 = $this->client($client);
        $prefix = trim((string) $prefix, '/');
        $probe = ($prefix !== '' ? $prefix.'/' : '').'.webx-probe/'.Str::uuid().'.txt';
        $body = 'webx-'.Str::random(32);

        // 1. Bucket : existence et droit de lister sous le préfixe (s3:ListBucket). Réseau et
        //    identifiants se jouent ici. ListObjectsV2 (et non HeadBucket, sans corps de réponse)
        //    donne un code d'erreur précis : NoSuchBucket, InvalidAccessKeyId, AccessDenied…
        try {
            $s3->listObjectsV2(['Bucket' => $bucket, 'Prefix' => $prefix !== '' ? $prefix.'/' : '', 'MaxKeys' => 1]);
            $this->pass('bucket', 'Bucket et liste des fichiers', 'bucket', "Le bucket « {$bucket} » existe ; permission s3:ListBucket accordée".($prefix !== '' ? " pour le préfixe « {$prefix}/ »." : '.'));
        } catch (Throwable $e) {
            $this->failFrom($e, 'bucket', 'Bucket et liste des fichiers', 's3:ListBucket', $bucket);

            return $this->result($started, $region);
        }

        // 2. Région (s3:GetBucketLocation) : avertissement seulement si la permission manque.
        try {
            $location = $s3->getBucketLocation(['Bucket' => $bucket])->get('LocationConstraint') ?: 'us-east-1';
            $region = $location === 'EU' ? 'eu-west-1' : $location;
            $configured = $client['region'] ?? 'us-east-1';
            if (filled($client['endpoint'] ?? null) && $region !== $configured) {
                // Services compatibles S3 : la région annoncée est souvent indicative.
                $this->warn('region', 'Région du bucket', 'configuration', "Le serveur annonce la région « {$region} » (configurée : « {$configured} »). Alignez-les si des erreurs de signature apparaissent.");
            } elseif ($region !== $configured) {
                $this->fail('region', 'Région du bucket', 'configuration', "Le bucket est dans la région « {$region} », pas « {$configured} » : corrigez la région de la connexion.");

                return $this->result($started, $region);
            } else {
                $this->pass('region', 'Région du bucket', 'configuration', "Région « {$region} » confirmée.");
            }
        } catch (Throwable $e) {
            [$category] = $this->classify($e, 's3:GetBucketLocation', $bucket);
            $this->warn('region', 'Région du bucket', $category === 'iam' ? 'iam' : 'configuration', $category === 'iam'
                ? 'Permission s3:GetBucketLocation absente : la région ne peut pas être vérifiée (fonctionnement non bloqué).'
                : 'Région non vérifiable : '.$this->explain($e, 's3:GetBucketLocation', $bucket));
        }

        // 4 à 6. Écriture, relecture, suppression d'un fichier témoin (sans ACL).
        try {
            $s3->putObject(['Bucket' => $bucket, 'Key' => $probe, 'Body' => $body, 'ContentType' => 'text/plain']);
            $this->pass('put', 'Téléverser', 'iam', 'Permission s3:PutObject accordée (aucune ACL envoyée).');
        } catch (Throwable $e) {
            $this->failFrom($e, 'put', 'Téléverser', 's3:PutObject', $bucket);

            return $this->result($started, $region);
        }

        try {
            $read = (string) $s3->getObject(['Bucket' => $bucket, 'Key' => $probe])->get('Body');
            $read === $body
                ? $this->pass('get', 'Lire', 'iam', 'Permission s3:GetObject accordée ; contenu relu identique.')
                : $this->fail('get', 'Lire', 'configuration', 'Le fichier relu diffère du fichier écrit (proxy ou cache intermédiaire ?).');
        } catch (Throwable $e) {
            $this->failFrom($e, 'get', 'Lire', 's3:GetObject', $bucket);
        }

        $this->checkExposure($s3, $bucket, $probe, $body, $mode, $publicBases);

        try {
            $s3->deleteObject(['Bucket' => $bucket, 'Key' => $probe]);
            $this->pass('delete', 'Supprimer', 'iam', 'Permission s3:DeleteObject accordée ; fichier témoin supprimé.');
        } catch (Throwable $e) {
            $this->failFrom($e, 'delete', 'Supprimer', 's3:DeleteObject', $bucket);
        }

        return $this->result($started, $region);
    }

    private function checkConfiguration(array $client, string $bucket, string $mode, array $publicBases): bool
    {
        $endpoint = $client['endpoint'] ?? null;
        if ($endpoint && ! filter_var($endpoint, FILTER_VALIDATE_URL)) {
            $this->fail('config', 'Paramètres', 'configuration', 'Endpoint invalide.');

            return false;
        }
        if (! preg_match('/^[a-z0-9][a-z0-9.-]{1,61}[a-z0-9]$/', $bucket)) {
            $this->fail('config', 'Paramètres', 'configuration', 'Nom de bucket invalide.');

            return false;
        }
        $notes = [];
        if ($endpoint && str_starts_with($endpoint, 'http://')) {
            $notes[] = 'HTTPS désactivé : les clés et les fichiers transitent en clair, à réserver à un réseau privé.';
        }
        if ($mode === 'public' && $publicBases === []) {
            $notes[] = 'Aucune URL publique ni CDN : les fichiers seront servis par l’endpoint S3.';
        }
        $notes
            ? $this->warn('config', 'Paramètres', 'configuration', implode(' ', $notes))
            : $this->pass('config', 'Paramètres', 'configuration', 'Paramètres cohérents.');

        return true;
    }

    /**
     * Exposition : requête anonyme (sans signature) sur le fichier témoin.
     * Privé : elle doit être refusée. Public : elle doit aboutir, sinon les visiteurs
     * ne verront pas les images (lecture publique ou CDN à configurer côté bucket).
     */
    private function checkExposure(S3Client $s3, string $bucket, string $probe, string $body, string $mode, array $publicBases): void
    {
        $direct = $s3->getObjectUrl($bucket, $probe);
        $urls = $mode === 'public'
            ? array_map(fn ($base) => rtrim($base, '/').'/'.$probe, $publicBases ?: [])
            : [];
        $urls[] = $direct;

        $readable = [];
        foreach (array_unique($urls) as $url) {
            try {
                $response = Http::timeout(8)->withOptions(['allow_redirects' => false])->get($url);
                if ($response->successful() && $response->body() === $body) {
                    $readable[] = $url;
                }
            } catch (Throwable) {
                // Injoignable sans signature : non lisible publiquement.
            }
        }

        if ($mode !== 'public') {
            $readable === []
                ? $this->pass('exposure', 'Aucun accès public', 'exposition', 'Une requête anonyme sur un fichier de l’espace privé est bien refusée.')
                : $this->fail('exposure', 'Aucun accès public', 'exposition', 'Les fichiers de cet espace privé sont lisibles sans authentification. Retirez la lecture publique de ce bucket ou de ce préfixe (politique du bucket) avant d’y stocker des documents.');

            return;
        }

        $viaPublic = array_values(array_filter($readable, fn ($u) => $u !== $direct));
        if ($publicBases && $viaPublic) {
            $this->pass('exposure', 'Accès public', 'exposition', 'Les fichiers sont accessibles par l’URL publique / le CDN.');
        } elseif (! $publicBases && $readable) {
            $this->pass('exposure', 'Accès public', 'exposition', 'Les fichiers sont lisibles publiquement par l’endpoint.');
        } else {
            $this->warn('exposure', 'Accès public', 'exposition', 'Les fichiers ne sont pas lisibles sans authentification'.($publicBases ? ' par l’URL publique / le CDN' : '').' : les visiteurs ne verront pas les images. Autorisez la lecture publique de ce préfixe (politique du bucket) ou configurez le CDN. Ce réglage est indépendant des permissions IAM du compte.');
        }
    }

    private function client(array $client): S3Client
    {
        return new S3Client(array_filter([
            'version' => 'latest',
            'region' => $client['region'] ?? 'us-east-1',
            'endpoint' => $client['endpoint'] ?? null,
            'use_path_style_endpoint' => (bool) ($client['use_path_style_endpoint'] ?? false),
            'credentials' => filled($client['key'] ?? null) ? ['key' => $client['key'], 'secret' => (string) ($client['secret'] ?? '')] : null,
            'http' => ['connect_timeout' => 5, 'timeout' => 20],
            'retries' => 0,
        ], fn ($v) => $v !== null));
    }

    /**
     * Catégorie et message compréhensible d'une erreur S3 / réseau.
     *
     * @return array{0: string, 1: string}
     */
    public function classify(Throwable $e, string $permission = '', string $bucket = ''): array
    {
        $aws = $e;
        while ($aws && ! $aws instanceof AwsException) {
            $aws = $aws->getPrevious();
        }
        $text = $e->getMessage();
        if ($aws instanceof AwsException) {
            $code = (string) $aws->getAwsErrorCode();
            $status = (int) $aws->getStatusCode();
            $text = $aws->getMessage();

            if (! $status && preg_match('/cURL error (\d+)/', $text, $m)) {
                return ['reseau', match ((int) $m[1]) {
                    6 => 'nom d’hôte introuvable : vérifiez l’endpoint (DNS).',
                    7 => 'connexion refusée : vérifiez l’adresse et le port de l’endpoint, et le pare-feu.',
                    28 => 'délai dépassé : le serveur ne répond pas (pare-feu, port, réseau).',
                    35, 51, 58, 60 => 'échec TLS : certificat invalide ou HTTPS non pris en charge sur ce port (vérifiez l’option SSL).',
                    52, 56 => 'connexion interrompue par le serveur (HTTPS sur un port HTTP ?).',
                    default => 'erreur réseau (cURL '.$m[1].').',
                }];
            }

            return match (true) {
                in_array($code, ['InvalidAccessKeyId', 'InvalidToken', 'ExpiredToken'], true) => ['identifiants', 'access key inconnue du serveur.'],
                $code === 'SignatureDoesNotMatch' => ['identifiants', 'secret key incorrecte (signature refusée).'],
                $code === 'NoSuchBucket' || ($status === 404 && $permission === 's3:ListBucket') => ['bucket', "le bucket « {$bucket} » n’existe pas. Créez-le sur le serveur, ou demandez-le à son administrateur : le CMS ne crée pas de bucket (permission supplémentaire nécessaire)."],
                in_array($code, ['PermanentRedirect', 'AuthorizationHeaderMalformed', 'IllegalLocationConstraintException'], true) || $status === 301 => ['configuration', 'région incorrecte pour ce bucket.'],
                $code === 'InvalidBucketName' => ['configuration', 'nom de bucket refusé par le serveur.'],
                $code === 'AccessDenied' || $status === 403 => ['iam', "accès refusé : la permission {$permission} manque au compte".($bucket !== '' ? " sur « {$bucket} »" : '').'.'.($permission === 's3:ListBucket' ? ' Vérifiez aussi le nom du bucket : un bucket inexistant, ou hors des permissions du compte, produit la même réponse.' : '')],
                $code === 'NotImplemented' => ['configuration', 'opération non prise en charge par ce serveur.'],
                $code !== '' => ['configuration', $code.' : '.($aws->getAwsErrorMessage() ?: 'erreur du serveur S3').'.'],
                $status >= 500 => ['reseau', "le serveur S3 a répondu par une erreur {$status}."],
                $status > 0 => ['configuration', "réponse inattendue (HTTP {$status}) : l’endpoint est-il bien l’API S3 (et non la console d’administration) ?"],
                default => ['configuration', 'réponse illisible : l’endpoint ne semble pas être une API compatible S3.'],
            };
        }

        return ['configuration', $text];
    }

    public function explain(Throwable $e, string $permission = '', string $bucket = ''): string
    {
        return Redactor::clean($this->classify($e, $permission, $bucket)[1], $this->secrets, 400);
    }

    private function failFrom(Throwable $e, string $key, string $label, string $permission, string $bucket): void
    {
        [$category] = $this->classify($e, $permission, $bucket);
        $this->fail($key, $label, $category, ucfirst($this->explain($e, $permission, $bucket)));
    }

    private function pass(string $key, string $label, string $category, string $message): void
    {
        $this->steps[] = compact('key', 'label', 'category', 'message') + ['status' => 'ok'];
    }

    private function warn(string $key, string $label, string $category, string $message): void
    {
        $this->steps[] = compact('key', 'label', 'category', 'message') + ['status' => 'warn'];
    }

    private function fail(string $key, string $label, string $category, string $message): void
    {
        $this->steps[] = compact('key', 'label', 'category', 'message') + ['status' => 'fail'];
    }

    private function result(float $started, ?string $region): array
    {
        $failed = array_values(array_filter($this->steps, fn ($s) => $s['status'] === 'fail'));
        $ms = (int) round((microtime(true) - $started) * 1000);

        return [
            'ok' => $failed === [],
            'steps' => $this->steps,
            'ms' => $ms,
            'region' => $region,
            'message' => $failed === []
                ? "Configuration validée ({$ms} ms)."
                : self::CATEGORIES[$failed[0]['category']].' — '.$failed[0]['message'],
        ];
    }
}
