<?php

namespace App\Http\Controllers;

use App\Models\SocialIntegration;
use App\Models\SocialPublication;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Webhooks des plateformes. Toute requête dont la signature (ou le secret)
 * n'est pas vérifiée est rejetée (403) et journalisée.
 *  - Meta (WhatsApp, Facebook, Instagram) : vérification GET (hub.verify_token)
 *    puis signature HMAC-SHA256 du corps (X-Hub-Signature-256, clé secrète de l'application) ;
 *  - Telegram : en-tête X-Telegram-Bot-Api-Secret-Token.
 */
class WebhookController extends Controller
{
    public function metaVerify(Request $request): Response
    {
        $token = (string) $request->query('hub_verify_token');
        $valid = $request->query('hub_mode') === 'subscribe' && $token !== '' && SocialIntegration::query()
            ->whereIn('platform', ['whatsapp', 'facebook', 'instagram'])->get()
            ->contains(fn (SocialIntegration $i) => hash_equals((string) $i->credential('verify_token'), $token));

        abort_unless($valid, 403);

        return response((string) $request->query('hub_challenge'), 200, ['Content-Type' => 'text/plain']);
    }

    public function meta(Request $request, AuditLogger $audit): JsonResponse
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('X-Hub-Signature-256');
        $integration = SocialIntegration::query()->whereIn('platform', ['whatsapp', 'facebook', 'instagram'])->get()
            ->first(fn (SocialIntegration $i) => $i->hasCredential('app_secret')
                && hash_equals('sha256='.hash_hmac('sha256', $payload, $i->credential('app_secret')), $signature));

        if (! $integration) {
            $audit->security('webhook.invalid_signature', 'Webhook Meta rejeté : signature invalide.');
            abort(403);
        }

        // Statuts de remise des messages WhatsApp (sent, delivered, read, failed).
        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) data_get($change, 'value.statuses', []) as $status) {
                    $this->recordWhatsAppStatus((string) ($status['id'] ?? ''), (string) ($status['status'] ?? ''));
                }
            }
        }

        return response()->json(['received' => true]);
    }

    public function telegram(Request $request, int $integration, AuditLogger $audit): JsonResponse
    {
        $model = SocialIntegration::query()->where('platform', 'telegram')->find($integration);
        $secret = (string) $model?->credential('webhook_secret');
        if (! $model || $secret === '' || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
            $audit->security('webhook.invalid_signature', 'Webhook Telegram rejeté : secret invalide.');
            abort(403);
        }

        return response()->json(['received' => true]);
    }

    private function recordWhatsAppStatus(string $messageId, string $status): void
    {
        if ($messageId === '' || ! in_array($status, ['sent', 'delivered', 'read', 'failed'], true)) {
            return;
        }
        $publication = SocialPublication::query()->where('platform', 'whatsapp')->whereJsonContains('meta->message_ids', $messageId)->first();
        if ($publication) {
            $meta = $publication->meta ?? [];
            $meta['delivery'][$status] = ($meta['delivery'][$status] ?? 0) + 1;
            $publication->update(['meta' => $meta]);
        }
    }
}
