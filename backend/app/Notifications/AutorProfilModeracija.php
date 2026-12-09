<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AutorProfilModeracija extends Notification
{
    use Queueable;

    public function __construct(public bool $odobreno, public ?string $razlog = null) {}

    public function via(object $notifiable): array
    {
        return ($notifiable->obavijesti_status ?? true) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->odobreno) {
            return (new MailMessage)
                ->subject('Autorski profil je odobren')
                ->greeting('Dobra vijest!')
                ->line('Izmjene vašeg autorskog profila su odobrene i vidljive su čitaocima.')
                ->salutation('Srdačan pozdrav, Turistička organizacija Grada Teslić');
        }

        return (new MailMessage)
            ->subject('Autorski profil je vraćen na doradu')
            ->greeting('Obavijest')
            ->line('Izmjene vašeg autorskog profila su vraćene na doradu.')
            ->line('Razlog: '.($this->razlog ?: 'nije naveden'))
            ->action('Uredi profil', url('/nalog/autor/profil'))
            ->salutation('Srdačan pozdrav, Turistička organizacija Grada Teslić');
    }
}
