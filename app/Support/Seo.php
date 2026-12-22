<?php

namespace App\Support;

/**
 * Métadonnées SEO d'une page : titre, description, image Open Graph,
 * URL canonique et données structurées schema.org (JSON-LD).
 */
final class Seo
{
    /** @param list<array<string, mixed>> $jsonLd */
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?string $image = null,
        public string $type = 'website',
        public ?string $canonical = null,
        public array $jsonLd = [],
        public bool $noindex = false,
        public ?string $publishedAt = null,
    ) {}

    /** @param list<array<string, mixed>> $jsonLd */
    public static function make(?string $title = null, ?string $description = null, ?string $image = null, string $type = 'website', array $jsonLd = []): self
    {
        return new self($title, $description, $image, $type, null, $jsonLd);
    }

    public function fullTitle(): string
    {
        $site = Settings::get('site_name', 'CEMESSAF');
        $sep = ' '.(Settings::get('seo_title_separator') ?: '|').' ';

        return $this->title
            ? $this->title.$sep.$site
            : $site.$sep.Settings::get('site_full_name');
    }

    public function metaDescription(): string
    {
        return mb_strimwidth(trim((string) ($this->description ?: Settings::get('default_seo_description'))), 0, 300, '…');
    }

    public function canonicalUrl(): string
    {
        return $this->canonical ?? url()->current();
    }

    public function imageUrl(): string
    {
        return $this->image ?? app(\App\Services\IdentityService::class)->logoUrl('share') ?? asset('images/og-default.png');
    }

    public function jsonLdScript(): string
    {
        $graph = array_merge([self::organization()], $this->jsonLd);

        return json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
        ) ?: '{}';
    }

    /** @return array<string, mixed> */
    public static function organization(): array
    {
        return [
            '@type' => 'MedicalOrganization',
            '@id' => url('/').'#organisation',
            'name' => Settings::get('site_full_name'),
            'alternateName' => Settings::get('site_name'),
            'url' => url('/'),
            'logo' => app(\App\Services\IdentityService::class)->logoUrl('main') ?? asset('images/logo-cemessaf.svg'),
            'slogan' => Settings::get('tagline'),
        ] + array_filter(['description' => Settings::get('site_description')]);
    }

    /** @return array<string, mixed> */
    public static function clinic(\App\Models\Site $site): array
    {
        $data = [
            '@type' => 'MedicalClinic',
            '@id' => route('sites.show', $site).'#clinique',
            'name' => $site->name,
            'url' => route('sites.show', $site),
            'parentOrganization' => ['@id' => url('/').'#organisation'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $site->address,
                'addressLocality' => $site->city,
                'addressCountry' => 'CM',
            ],
            'telephone' => $site->phones[0] ?? null,
            'email' => $site->emails[0] ?? null,
            'medicalSpecialty' => $site->specialties ?? [],
        ];
        if ($site->hasCoordinates()) {
            $data['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $site->latitude, 'longitude' => $site->longitude];
        }
        if ($site->image_path) {
            $data['image'] = Media::url($site->image_path, 'lg');
        }

        return array_filter($data, fn ($v) => $v !== null && $v !== []);
    }
}
