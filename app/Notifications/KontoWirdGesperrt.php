<?php

namespace App\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Ankündigung der Sperre eines Elternkontos ohne Kind, ohne jede Angabe zu einem Kind */
final class KontoWirdGesperrt extends Notification
{
    public function __construct(private readonly CarbonImmutable $day) {}

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)->subject(__('Ihr Konto beim EduKSX-Portal wird gesperrt'))->greeting(__('Guten Tag'))
            ->line(__('Ihr Konto beim EduKSX-Portal wird nicht mehr gebraucht. Es wird am :datum gesperrt und später gelöscht.', ['datum' => $this->day->format('d.m.Y')]))
            ->line(__('Brauchen Sie das Konto noch? Bitte melden Sie sich vorher bei der Schulverwaltung.'))->salutation('EduKSX-Portal');
    }
}
