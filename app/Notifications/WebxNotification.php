<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification interne Web-X : affichée dans le back-office (cloche) et,
 * si activée, envoyée par e-mail. Traitée en file d'attente.
 */
abstract class WebxNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $sendMail = true;

    public function __construct()
    {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    abstract public function title(): string;

    abstract public function body(): string;

    abstract public function url(): ?string;

    public function icon(): string
    {
        return 'bell';
    }

    /** info | success | warning | danger */
    public function level(): string
    {
        return 'info';
    }

    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail'];
        }
        $channels = ['database'];
        if ($this->sendMail && ($notifiable->notify_by_email ?? true)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title(), 'body' => $this->body(), 'url' => $this->url(), 'icon' => $this->icon(), 'level' => $this->level()];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('[Web-X] '.$this->title())->greeting($this->title())->line($this->body());
        if ($this->level() === 'danger') {
            $mail->error();
        }

        return $this->url() ? $mail->action('Ouvrir dans l’administration', $this->url()) : $mail;
    }
}
