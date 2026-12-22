<?php

namespace App\Notifications;

use App\Models\Appointment;

class NewAppointmentRequest extends WebxNotification
{
    public function __construct(public Appointment $appointment)
    {
        parent::__construct();
    }

    public function title(): string { return 'Nouvelle demande de rendez-vous '.$this->appointment->reference; }

    public function body(): string
    {
        $a = $this->appointment;

        return "{$a->name} ({$a->phone}) : {$a->reason}, souhaité le ".$a->preferred_date->translatedFormat('j F Y').' à '.$a->preferred_time.($a->profile ? ' — '.$a->profile->name : '').'.';
    }

    public function url(): ?string { return route('admin.appointments.show', $this->appointment); }

    public function icon(): string { return 'calendar-plus'; }
}
