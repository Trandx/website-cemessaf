<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Accusé de réception envoyé au visiteur. */
class AppointmentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Appointment $appointment)
    {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->appointment;

        return (new MailMessage)
            ->subject('Demande de rendez-vous reçue — '.$a->reference)
            ->greeting('Bonjour '.$a->name.',')
            ->line('Nous avons bien reçu votre demande de rendez-vous ('.$a->reason.') pour le '.$a->preferred_date->translatedFormat('l j F Y').' à '.$a->preferred_time.'.')
            ->line('Votre référence : **'.$a->reference.'**. Elle vous permet de suivre l’état de votre demande.')
            ->action('Suivre ma demande', route('appointments.track'))
            ->line('Nous vous recontacterons pour confirmer le rendez-vous.')
            ->salutation('L’équipe '.Settings::get('site_name'));
    }
}
