<?php

namespace App\Support;

/** Réglages du module de prise de rendez-vous (Paramètres › Prise de rendez-vous). */
final class AppointmentSettings
{
    public static function modes(): array
    {
        return array_values(array_filter(['call', 'whatsapp', 'form'], fn ($m) => Settings::get("appointments_{$m}_enabled", '1') === '1'));
    }

    /** @return list<string> */
    public static function reasons(): array
    {
        $raw = Settings::get('appointments_reasons') ?: "Consultation d’ophtalmologie\nSoins bucco-dentaires\nContrôle ou suivi\nAutre motif";

        return array_values(array_filter(array_map('trim', preg_split('/\R/', $raw))));
    }

    public static function whatsappTemplate(): string
    {
        return Settings::get('appointments_whatsapp_message') ?: 'Bonjour, je souhaite prendre un rendez-vous.';
    }

    public static function minDays(): int
    {
        return max(0, (int) (Settings::get('appointments_min_days') ?? 1));
    }

    public static function maxDays(): int
    {
        return max(7, (int) (Settings::get('appointments_max_days') ?? 90));
    }

    public static function visitorEmails(): bool
    {
        return Settings::get('appointments_visitor_emails', '1') === '1';
    }

    public static function intro(): ?string
    {
        return Settings::get('appointments_intro');
    }

    /** Créneaux horaires proposés (pas de 30 min). @return list<string> */
    public static function timeSlots(): array
    {
        $start = Settings::get('appointments_slot_start') ?: '08:00';
        $end = Settings::get('appointments_slot_end') ?: '17:00';
        $slots = [];
        for ($t = strtotime($start); $t <= strtotime($end); $t += 1800) {
            $slots[] = date('H:i', $t);
        }

        return $slots;
    }
}
