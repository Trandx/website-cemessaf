<?php

namespace App\Services\Storage;

use RuntimeException;

/** Anomalie d'un fichier lors d'une migration, avec sa catégorie (source, contenu, réseau, iam…). */
final class MigrationIssue extends RuntimeException
{
    public function __construct(string $message, public readonly string $category = 'contenu')
    {
        parent::__construct($message);
    }
}
