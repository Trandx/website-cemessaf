<?php

namespace App\Services\Social\Data;

use Carbon\CarbonInterface;

final class ConnectionResult
{
    public function __construct(
        public bool $ok,
        public string $message,
        public ?string $accountName = null,
        public ?CarbonInterface $expiresAt = null,
        public bool $expired = false,
        /** @var array<string, mixed> paramètres non secrets découverts (ex. nom public du canal) */
        public array $settings = [],
    ) {}

    public static function success(string $message, ?string $accountName = null, ?CarbonInterface $expiresAt = null, array $settings = []): self
    {
        return new self(true, $message, $accountName, $expiresAt, false, $settings);
    }

    public static function failure(string $message, bool $expired = false): self
    {
        return new self(false, $message, null, null, $expired);
    }
}
