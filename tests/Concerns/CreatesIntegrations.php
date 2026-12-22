<?php

namespace Tests\Concerns;

use App\Models\SocialIntegration;

trait CreatesIntegrations
{
    /** @param array<string, string> $credentials */
    protected function integration(string $platform, array $credentials, array $attributes = [], array $settings = []): SocialIntegration
    {
        $integration = new SocialIntegration(array_merge([
            'platform' => $platform,
            'name' => ucfirst($platform).' test',
            'account_id' => '1234567890',
            'is_active' => true,
            'settings' => $settings,
        ], $attributes));
        $integration->mergeCredentials($credentials);
        $integration->save();

        return $integration->fresh();
    }
}
