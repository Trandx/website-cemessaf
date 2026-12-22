<?php

namespace App\Notifications;

use App\Models\SocialIntegration;

/** Jeton expiré, jeton bientôt expiré ou erreur de connexion à un réseau social. */
class IntegrationAlert extends WebxNotification
{
    public function __construct(public SocialIntegration $integration, public string $kind, public ?string $detail = null)
    {
        parent::__construct();
    }

    public function title(): string
    {
        return match ($this->kind) {
            'expired' => 'Jeton expiré : '.$this->integration->name,
            'expiring' => 'Jeton bientôt expiré : '.$this->integration->name,
            default => 'Erreur de connexion : '.$this->integration->name,
        };
    }

    public function body(): string
    {
        return match ($this->kind) {
            'expired' => 'Les diffusions vers '.$this->integration->name.' sont bloquées. Renouvelez les informations d’authentification.',
            'expiring' => 'Le jeton expire le '.$this->integration->token_expires_at?->translatedFormat('j F Y').' et ne peut pas être renouvelé automatiquement.',
            default => 'Le test de connexion a échoué : '.($this->detail ?? 'erreur inconnue'),
        };
    }

    public function url(): ?string { return route('admin.integrations.edit', $this->integration); }

    public function icon(): string { return $this->kind === 'expiring' ? 'hourglass' : 'plug-zap'; }

    public function level(): string { return $this->kind === 'expiring' ? 'warning' : 'danger'; }
}
