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
        return (new MailMessage)->subject(__('Neue Mitteilung der Schule'))->greeting(__('Guten Tag'))
            ->line(__('Im Portal der Schule liegt eine neue Mitteilung für Sie. Aus Gründen des Datenschutzes steht der Inhalt nur im Portal.'))
            ->action(__('Portal öffnen'), route('mitteilungen'))
            ->line(__('E-Mails lassen sich im Portal unter «Benachrichtigungen» abschalten.'))->salutation('EduKSX-Portal');
    }
}
