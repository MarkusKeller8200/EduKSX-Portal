<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Neutrale E-Mail ohne Namen, Kind und Thema */
final class NeueMitteilung extends Notification
{
    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)->subject('Neue Mitteilung der Schule')->greeting('Guten Tag')
            ->line('Im Portal der Schule liegt eine neue Mitteilung für Sie. Aus Gründen des Datenschutzes steht der Inhalt nur im Portal.')
            ->action('Portal öffnen', route('mitteilungen'))
            ->line('E-Mails lassen sich im Portal unter «Benachrichtigungen» abschalten.')->salutation('EduKSX-Portal');
    }
}
