<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\SocialIntegration;
use App\Notifications\IntegrationAlert;
use App\Services\Social\ConnectorRegistry;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Paramètres › Réseaux sociaux et intégrations.
 * Réservé à la permission integrations.manage. Les secrets ne sont jamais renvoyés
 * au navigateur : un champ secret laissé vide conserve la valeur enregistrée.
 */
class IntegrationController extends Controller
{
    use HandlesContent;

    public function __construct(private ConnectorRegistry $registry) {}

    public function index(): View
    {
        $this->authorize('integrations.manage');

        return view('admin.integrations.index', [
            'integrations' => SocialIntegration::query()->withCount(['publications as published_count' => fn ($q) => $q->where('status', 'published'), 'publications as failed_count' => fn ($q) => $q->where('status', 'failed')])->orderBy('platform')->orderBy('name')->get(),
            'connectors' => $this->registry->all(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('integrations.manage');
        $platform = $this->registry->exists((string) $request->query('plateforme')) ? $request->query('plateforme') : null;

        return view('admin.integrations.form', [
            'integration' => new SocialIntegration(['platform' => $platform, 'is_active' => true]),
            'connectors' => $this->registry->all(),
            'connector' => $platform ? $this->registry->for($platform) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('integrations.manage');
        $request->validate(['platform' => ['required', Rule::in(array_keys(config('social.connectors')))]]);
        $integration = new SocialIntegration(['platform' => $request->input('platform'), 'created_by' => $request->user()->id]);
        $this->fillFromRequest($integration, $request, true);
        $this->audit('integration.created', "Ajout de l’intégration « {$integration->name} » ({$integration->platform})", $integration);

        return redirect()->route('admin.integrations.edit', $integration)->with('success', 'Intégration enregistrée (identifiants chiffrés). Testez maintenant la connexion.');
    }

    public function edit(SocialIntegration $integration): View
    {
        $this->authorize('integrations.manage');

        return view('admin.integrations.form', [
            'integration' => $integration,
            'connectors' => $this->registry->all(),
            'connector' => $integration->connector(),
            'recent' => $integration->publications()->with('post')->latest('id')->limit(8)->get(),
        ]);
    }

    public function update(Request $request, SocialIntegration $integration): RedirectResponse
    {
        $this->authorize('integrations.manage');
        $renewed = collect($request->input('credentials', []))->filter(fn ($v) => filled($v))->keys()->all();
        $this->fillFromRequest($integration, $request, false);
        if ($renewed) {
            $integration->forceFill(['status' => 'unknown', 'last_error' => null, 'expiry_notified_at' => null, 'last_refreshed_at' => now()])->save();
        }
        // Les noms des champs modifiés sont journalisés, jamais leurs valeurs.
        $this->audit('integration.updated', "Modification de l’intégration « {$integration->name} »", $integration, ['credentials_renewed' => $renewed]);

        return redirect()->route('admin.integrations.edit', $integration)->with('success', $renewed ? 'Identifiants renouvelés. Testez la connexion.' : 'Intégration mise à jour.');
    }

    public function test(SocialIntegration $integration): RedirectResponse
    {
        $this->authorize('integrations.manage');
        $result = $integration->connector()->test($integration);
        $integration->forceFill([
            'status' => $result->ok ? 'connected' : ($result->expired ? 'expired' : 'error'),
            'last_error' => $result->ok ? null : $result->message,
            'last_tested_at' => now(),
            'account_name' => $result->accountName ?? $integration->account_name,
            'token_expires_at' => $result->expiresAt ?? $integration->token_expires_at,
            'settings' => array_merge($integration->settings ?? [], array_filter($result->settings)),
        ])->save();
        $this->audit('integration.tested', "Test de « {$integration->name} » : ".($result->ok ? 'réussi' : 'échec'), $integration);

        if (! $result->ok) {
            Notifier::send('integrations', new IntegrationAlert($integration, $result->expired ? 'expired' : 'error', $result->message));
        }

        return back()->with($result->ok ? 'success' : 'error', $result->message);
    }

    public function refresh(SocialIntegration $integration): RedirectResponse
    {
        $this->authorize('integrations.manage');
        $ok = $integration->connector()->refresh($integration);
        $this->audit('integration.refreshed', "Renouvellement du jeton de « {$integration->name} » : ".var_export($ok, true), $integration);

        return back()->with($ok ? 'success' : ($ok === null ? 'info' : 'error'), match ($ok) {
            true => 'Jeton renouvelé'.($integration->token_expires_at ? ' jusqu’au '.$integration->token_expires_at->translatedFormat('j F Y à H\hi') : '').'.',
            null => 'Cette plateforme ne permet pas le renouvellement automatique : saisissez un nouveau jeton dans le formulaire.',
            false => 'Le renouvellement a échoué : vérifiez les identifiants ou saisissez un nouveau jeton.',
        });
    }

    public function toggle(SocialIntegration $integration): RedirectResponse
    {
        $this->authorize('integrations.manage');
        $integration->update(['is_active' => ! $integration->is_active]);
        $this->audit('integration.toggled', ($integration->is_active ? 'Activation' : 'Désactivation')." de « {$integration->name} »", $integration);

        return back()->with('success', $integration->is_active ? 'Intégration activée.' : 'Intégration désactivée : aucune diffusion ne passera par ce compte.');
    }

    public function destroy(SocialIntegration $integration): RedirectResponse
    {
        $this->authorize('integrations.manage');
        $report = rescue(fn () => $integration->connector()->revoke($integration), 'Révocation non effectuée (plateforme injoignable).', false);
        $integration->publications()->where('status', 'pending')->update(['status' => 'cancelled']);
        $integration->forceFill(['credentials' => null])->save(); // effacement des secrets avant suppression
        $integration->delete();
        $this->audit('integration.deleted', "Suppression de l’intégration « {$integration->name} » — {$report}", $integration);

        return redirect()->route('admin.integrations.index')->with('success', 'Intégration supprimée et identifiants effacés. '.$report);
    }

    private function fillFromRequest(SocialIntegration $integration, Request $request, bool $creating): void
    {
        $connector = $this->registry->for($integration->platform);
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'account_id' => [$connector->accountField()['required'] ? 'required' : 'nullable', 'string', 'max:190'],
            'is_active' => ['nullable', 'boolean'],
        ];
        foreach ($connector->credentialFields() as $key => $field) {
            $required = $field['required'] && ($creating || ! $integration->hasCredential($key));
            $rules["credentials.$key"] = [$required ? 'required' : 'nullable', 'string', 'max:4000'];
        }
        foreach ($connector->settingFields() as $key => $field) {
            $rules["settings.$key"] = ['nullable', 'string', 'max:'.($field['type'] === 'textarea' ? 20000 : 500)];
            if (($field['type'] ?? '') === 'select') {
                $rules["settings.$key"][] = Rule::in(array_keys($field['options']));
            }
        }
        $names = ['name' => 'nom', 'account_id' => mb_strtolower($connector->accountField()['label'])];
        foreach ($connector->credentialFields() as $key => $field) {
            $names["credentials.$key"] = mb_strtolower($field['label']);
        }
        $data = $request->validate($rules, [], $names);

        $integration->fill([
            'name' => $data['name'],
            'account_id' => $data['account_id'] ?? null,
            'is_active' => $request->boolean('is_active', $creating),
            'settings' => array_merge($integration->settings ?? [], array_filter($data['settings'] ?? [], fn ($v) => $v !== null)),
        ]);
        $integration->mergeCredentials($data['credentials'] ?? []);
        $integration->save();
    }
}
