<?php

namespace App\Services\Social\Data;

final class PublishResult
{
    public function __construct(
        public ?string $externalId = null,
        public ?string $externalUrl = null,
        public string $message = 'Publication effectuée.',
        public bool $manual = false,
        /** @var array<string, mixed> */
        public array $meta = [],
    ) {}

    /** Partage assisté : aucune API, l'administrateur publie via le lien fourni. */
    public static function manual(string $shareUrl, string $message): self
    {
        return new self(null, $shareUrl, $message, true);
    }
}
