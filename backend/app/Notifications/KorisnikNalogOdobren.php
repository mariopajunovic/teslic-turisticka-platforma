<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class KorisnikNalogOdobren extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Vaš nalog je odobren - Turistička organizacija Grada Teslić')
            ->greeting('Zdravo!')
            ->line('Vaš nalog na portalu Turističke organizacije Grada Teslić je odobren. Sada se možete prijaviti i objavljivati sadržaj.')
            ->action('Prijavite se', url('/prijava'))
            ->salutation('Srdačan pozdrav, Turistička organizacija Grada Teslić');
    }
}
