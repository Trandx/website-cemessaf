<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Information du visiteur : confirmation, refus, nouvelle date proposée, annulation. */
class AppointmentStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Appointment $appointment, public ?string $note = null)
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
        $mail = (new MailMessage)->greeting('Bonjour '.$a->name.',')->salutation('L’équipe '.Settings::get('site_name'));

        $mail = match ($a->status) {
            'confirmed' => $mail->subject('Rendez-vous confirmé — '.$a->reference)->line('Votre rendez-vous est confirmé le **'.$a->displayDate().'**.'),
            'rescheduled' => $mail->subject('Nouvelle date proposée — '.$a->reference)->line('Nous vous proposons une nouvelle date : **'.$a->displayDate().'**.')->line('Si elle ne vous convient pas, contactez-nous.'),
            'refused' => $mail->subject('Demande de rendez-vous — '.$a->reference)->line('Nous ne pouvons malheureusement pas donner suite à votre demande.'),
            'cancelled' => $mail->subject('Rendez-vous annulé — '.$a->reference)->line('Votre rendez-vous a été annulé.'),
            default => $mail->subject('Votre demande de rendez-vous — '.$a->reference)->line('Le statut de votre demande a été mis à jour : '.$a->statusLabel().'.'),
        };
        if ($this->note) {
            $mail->line($this->note);
        }

        return $mail->action('Suivre ma demande', route('appointments.track'));
    }
}
