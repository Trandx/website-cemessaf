<?php

namespace App\Logging;

use App\Services\Social\Redactor;
use Illuminate\Log\Logger;
use Monolog\LogRecord;

/**
 * Processeur Monolog : masque jetons, clés et secrets dans tous les journaux
 * (message et contexte), y compris les traces d'exceptions des API externes.
 */
class RedactSecrets
{
    private const SENSITIVE_KEYS = '/(token|secret|password|authorization|api[_-]?key|credentials)/i';

    public function __invoke(Logger $logger): void
    {
        foreach ($logger->getHandlers() as $handler) {
            $handler->pushProcessor(function (LogRecord $record): LogRecord {
                return $record->with(
                    message: Redactor::clean($record->message, [], 0),
                    context: $this->scrub($record->context),
                );
            });
        }
    }

    private function scrub(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEYS, $key)) {
                $data[$key] = '[masqué]';
            } elseif (is_array($value)) {
                $data[$key] = $this->scrub($value);
            } elseif (is_string($value)) {
                $data[$key] = Redactor::clean($value, [], 0);
            } elseif ($value instanceof \Throwable) {
                // Les messages d'exception des clients HTTP peuvent contenir des URL avec jeton.
                $data[$key] = Redactor::clean(get_class($value).': '.$value->getMessage().' @ '.$value->getFile().':'.$value->getLine()."\n".$value->getTraceAsString(), [], 0);
            }
        }

        return $data;
    }
}
