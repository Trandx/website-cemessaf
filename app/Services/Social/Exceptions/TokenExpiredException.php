<?php

namespace App\Services\Social\Exceptions;

/** Jeton expiré ou révoqué : l'intégration doit être renouvelée. */
class TokenExpiredException extends PublishException {}
