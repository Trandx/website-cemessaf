<?php

namespace App\Services\Storage;

use Aws\Exception\AwsException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Throwable;

/**
 * État d'un fichier sur un disque, sans confondre « absent » et « impossible à vérifier ».
 *
 * Sur S3/RustFS, HeadObject répond 404 pour un objet absent… à condition que le compte ait
 * s3:ListBucket ; sinon il répond 403. Flysystem traduit les deux par la même exception
 * (« Unable to check existence »). Ici :
 *  - 404 / NoSuchKey            → absent ;
 *  - 403                         → nouvelle tentative par la liste (ListObjectsV2 sur la clé exacte) ;
 *  - autre erreur (réseau, clés) → état inconnu, avec sa catégorie : jamais assimilé à une absence.
 *
 * Renvoie aussi les éléments de contrôle d'intégrité disponibles : taille, SHA-256 déposé en
 * métadonnée par le CMS, ETag (MD5 seulement pour un envoi en une partie).
 */
final class ObjectProbe
{
    public const ABSENT = 'absent';

    public const PRESENT = 'present';

    public const UNKNOWN = 'unknown';

    /**
     * @return array{state: string, size: ?int, sha256: ?string, md5: ?string, category: ?string, error: ?string}
     */
    public static function inspect(Filesystem $disk, string $path): array
    {
        if (! $disk instanceof AwsS3V3Adapter) {
            try {
                return $disk->exists($path)
                    ? self::found((int) $disk->size($path))
                    : self::result(self::ABSENT);
            } catch (Throwable $e) {
                return self::result(self::UNKNOWN, category: 'configuration', error: $e->getMessage());
            }
        }

        $client = $disk->getClient();
        $bucket = $disk->getConfig()['bucket'];
        $key = $disk->path($path);
        try {
            $head = $client->headObject(['Bucket' => $bucket, 'Key' => $key]);
            $meta = array_change_key_case((array) $head->get('Metadata'));

            return self::found((int) $head->get('ContentLength'), $meta['sha256'] ?? null, self::md5FromEtag((string) $head->get('ETag')));
        } catch (Throwable $e) {
            $status = self::status($e);
            if ($status === 404 || self::code($e) === 'NoSuchKey') {
                return self::result(self::ABSENT);
            }
            if ($status !== 403) {
                [$category, $message] = app(StorageDiagnostics::class)->classify($e, 's3:GetObject', $bucket);

                return self::result(self::UNKNOWN, category: $category, error: $message);
            }
        }

        // 403 : soit l'objet existe et s3:GetObject manque, soit il est absent et s3:ListBucket manque.
        try {
            $list = $client->listObjectsV2(['Bucket' => $bucket, 'Prefix' => $key, 'MaxKeys' => 1]);
            foreach ((array) $list->get('Contents') as $object) {
                if (($object['Key'] ?? null) === $key) {
                    return self::found((int) $object['Size'], null, self::md5FromEtag((string) ($object['ETag'] ?? '')));
                }
            }

            return self::result(self::ABSENT);
        } catch (Throwable $e) {
            return self::result(self::UNKNOWN, category: 'iam',
                error: 'vérification impossible : HeadObject refusé (403) et liste refusée ; permissions s3:GetObject et s3:ListBucket nécessaires.');
        }
    }

    /** Un ETag n'est un MD5 du contenu que pour un envoi en une seule partie, sans chiffrement KMS. */
    public static function md5FromEtag(string $etag): ?string
    {
        $etag = trim($etag, '"');

        return preg_match('/^[a-f0-9]{32}$/', $etag) ? $etag : null; // « …-N » = envoi multipart : pas un MD5
    }

    private static function found(int $size, ?string $sha256 = null, ?string $md5 = null): array
    {
        return self::result(self::PRESENT, $size, $sha256 && preg_match('/^[a-f0-9]{64}$/', $sha256) ? $sha256 : null, $md5);
    }

    private static function result(string $state, ?int $size = null, ?string $sha256 = null, ?string $md5 = null, ?string $category = null, ?string $error = null): array
    {
        return compact('state', 'size', 'sha256', 'md5', 'category', 'error');
    }

    private static function aws(Throwable $e): ?AwsException
    {
        while ($e && ! $e instanceof AwsException) {
            $e = $e->getPrevious();
        }

        return $e;
    }

    private static function status(Throwable $e): int
    {
        return (int) self::aws($e)?->getStatusCode();
    }

    private static function code(Throwable $e): string
    {
        return (string) self::aws($e)?->getAwsErrorCode();
    }
}
