<?php

namespace App\Services\Social;

use App\Services\Social\Contracts\SocialConnector;
use InvalidArgumentException;

/** Registre des connecteurs déclarés dans config/social.php. */
class ConnectorRegistry
{
    /** @var array<string, SocialConnector> */
    private array $instances = [];

    public function for(string $platform): SocialConnector
    {
        $class = config("social.connectors.$platform");
        if (! $class || ! is_subclass_of($class, SocialConnector::class)) {
            throw new InvalidArgumentException("Plateforme inconnue : {$platform}");
        }

        return $this->instances[$platform] ??= app($class);
    }

    /** @return array<string, SocialConnector> */
    public function all(): array
    {
        return collect(array_keys(config('social.connectors')))->mapWithKeys(fn ($p) => [$p => $this->for($p)])->all();
    }

    public function exists(string $platform): bool
    {
        return array_key_exists($platform, config('social.connectors'));
    }
}
