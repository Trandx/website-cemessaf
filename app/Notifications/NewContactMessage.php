<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewContactMessage extends Notification
{
    public function __construct(public ContactMessage $message) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = $this->message;

        return (new MailMessage)
            ->subject('Nouveau message depuis le site : '.$m->subject)
            ->greeting('Nouveau message de contact')
            ->line('Centre : '.($m->site?->name ?? '—'))
            ->line('De : '.$m->name.' <'.$m->email.'>'.($m->phone ? ' — '.$m->phone : ''))
            ->line('Objet : '.$m->subject)
            ->line($m->message)
            ->action('Ouvrir dans l’administration', route('admin.messages.show', $m))
            ->replyTo($m->email, $m->name);
    }
}
