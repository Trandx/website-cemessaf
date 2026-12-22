<?php

namespace App\Console\Commands;

use App\Models\SocialIntegration;
use App\Notifications\IntegrationAlert;
use App\Services\AuditLogger;
use App\Support\Notifier;
use Illuminate\Console\Command;

/**
 * Renouvelle les jetons qui expirent bientôt (LinkedIn, X, YouTube) et alerte
 * les administrateurs pour ceux qui ne peuvent pas l'être automatiquement.
 * Planifiée toutes les heures.
 */
class RefreshSocialTokens extends Command
{
    protected $signature = 'social:refresh-tokens';

    protected $description = 'Renouvelle les jetons des réseaux sociaux et signale les expirations';

    public function handle(AuditLogger $audit): int
    {
        $integrations = SocialIntegration::query()->where('is_active', true)->whereNotNull('token_expires_at')
            ->where('token_expires_at', '<=', now()->addDays(config('social.expiry_warning_days')))->get();

        foreach ($integrations as $integration) {
            $result = rescue(fn () => $integration->connector()->refresh($integration), false, false);

            if ($result === true) {
                $audit->log('integration.refreshed', "Jeton de « {$integration->name} » renouvelé automatiquement", $integration, [], null);
                $this->line("Renouvelé : {$integration->name}");
                continue;
            }
            if ($integration->token_expires_at->isPast()) {
                if ($integration->status !== 'expired') {
                    $integration->forceFill(['status' => 'expired'])->save();
                    Notifier::send('integrations', new IntegrationAlert($integration, 'expired'));
                }
            } elseif (! $integration->expiry_notified_at) {
                $integration->forceFill(['expiry_notified_at' => now()])->save();
                Notifier::send('integrations', new IntegrationAlert($integration, 'expiring'));
            }
            $this->warn("À renouveler manuellement : {$integration->name}");
        }

        return self::SUCCESS;
    }
}
