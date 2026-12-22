<?php

namespace App\Services\Storage;

/**
 * Politiques suggérées pour les espaces configurés :
 *  - IAM du compte du CMS : les cinq permissions nécessaires, limitées aux buckets utilisés,
 *    les actions sur les fichiers étant restreintes aux préfixes des espaces — jamais d'accès global ni de création de bucket ;
 *  - lecture publique (politique de bucket, distincte de l'IAM) : uniquement pour le
 *    préfixe de l'espace public, jamais pour l'espace privé.
 */
final class IamPolicy
{
    /**
     * @param  list<array{bucket: string, prefix: string, public: bool}>  $spaces
     */
    public static function account(array $spaces): array
    {
        $statements = [];
        foreach (collect($spaces)->groupBy('bucket') as $bucket => $group) {
            $prefixes = $group->pluck('prefix')->map(fn ($p) => trim((string) $p, '/'))->unique()->values();
            $wholeBucket = $prefixes->contains('');
            // s3:ListBucket reste au niveau du bucket : sans elle (ou avec une condition de préfixe),
            // S3 répond 403 au lieu de 404 pour un fichier absent, ce qui fausse les vérifications.
            $statements[] = ['Effect' => 'Allow', 'Action' => ['s3:ListBucket', 's3:GetBucketLocation'], 'Resource' => ["arn:aws:s3:::{$bucket}"]];
            // Les actions sur les fichiers sont limitées aux préfixes des espaces.
            $statements[] = ['Effect' => 'Allow', 'Action' => ['s3:GetObject', 's3:PutObject', 's3:DeleteObject'],
                'Resource' => $wholeBucket ? ["arn:aws:s3:::{$bucket}/*"] : $prefixes->map(fn ($p) => "arn:aws:s3:::{$bucket}/{$p}/*")->values()->all()];
        }

        return ['Version' => '2012-10-17', 'Statement' => $statements];
    }

    /** Lecture anonyme de l'espace public seulement (politique du bucket, pas de l'IAM). */
    public static function publicRead(string $bucket, string $prefix): array
    {
        $prefix = trim($prefix, '/');

        return ['Version' => '2012-10-17', 'Statement' => [[
            'Effect' => 'Allow', 'Principal' => ['AWS' => ['*']], 'Action' => ['s3:GetObject'],
            'Resource' => ["arn:aws:s3:::{$bucket}/".($prefix !== '' ? "{$prefix}/*" : '*')],
        ]]];
    }

    public static function json(array $policy): string
    {
        return json_encode($policy, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
