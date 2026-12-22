<?php

namespace App\Services\Social\Exceptions;

use RuntimeException;

/** Échec définitif : nouvelle tentative inutile (contenu refusé, paramètres invalides…). */
class PublishException extends RuntimeException
{
    public function __construct(string $message, public ?int $httpStatus = null)
    {
        parent::__construct($message);
    }
}
