<?php

namespace App\Services\Social\Exceptions;

/** Erreur temporaire (quota, panne, délai dépassé) : relance automatique. */
class TemporaryPublishException extends PublishException
{
    public function __construct(string $message, ?int $httpStatus = null, public ?int $retryAfter = null)
    {
        parent::__construct($message, $httpStatus);
    }
}
