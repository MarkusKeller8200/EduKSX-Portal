<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class KontoEingeladen extends Notification
{
    public function __construct(private readonly string $link) {}

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)->subject(__('Ihr Konto beim EduKSX-Portal'))->greeting(__('Guten Tag'))
            ->line(__('Für Sie wurde ein Konto beim EduKSX-Portal angelegt. Der Link gilt drei Tage.'))
            ->action(__('Passwort setzen'), $this->link)->salutation('EduKSX-Portal');
    }
}
