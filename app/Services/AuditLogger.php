<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Traçabilité des actions d'administration et des événements de sécurité.
 * Chaque entrée est écrite en base (consultable dans le back-office)
 * et dans le canal de journalisation « audit ».
 */
class AuditLogger
{
    /** @param array<string, mixed> $properties */
    public function log(string $action, string $description, ?Model $subject = null, array $properties = [], ?int $userId = null): AuditLog
    {
        $request = request();
        $entry = AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'description' => Str::limit($description, 490),
            'properties' => $properties ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => Str::limit((string) $request?->userAgent(), 250, ''),
        ]);

        Log::channel('audit')->info($action.' — '.$description, [
            'user_id' => $entry->user_id,
            'subject' => $entry->subject_type ? $entry->subject_type.'#'.$entry->subject_id : null,
            'ip' => $entry->ip_address,
        ] + $properties);

        return $entry;
    }

    /** @param array<string, mixed> $context */
    public function security(string $event, string $description, array $context = []): void
    {
        Log::channel('security')->warning($event.' — '.$description, $context + [
            'ip' => request()?->ip(),
            'user_agent' => Str::limit((string) request()?->userAgent(), 250, ''),
        ]);
        $this->log('security.'.$event, $description, null, $context);
    }
}
