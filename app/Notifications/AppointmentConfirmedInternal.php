<?php

namespace App\Notifications;

use App\Models\Appointment;

class AppointmentConfirmedInternal extends WebxNotification
{
    public function __construct(public Appointment $appointment, public string $by)
    {
        parent::__construct();
    }

    public function title(): string { return 'Rendez-vous confirmé '.$this->appointment->reference; }

    public function body(): string { return "{$this->appointment->name} : ".$this->appointment->displayDate().". Confirmé par {$this->by}."; }

    public function url(): ?string { return route('admin.appointments.show', $this->appointment); }

    public function icon(): string { return 'calendar-check'; }

    public function level(): string { return 'success'; }
}
