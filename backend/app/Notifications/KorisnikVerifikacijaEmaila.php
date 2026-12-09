<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class KorisnikVerifikacijaEmaila extends VerifyEmail
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Potvrdite email adresu - Turistička organizacija Grada Teslić')
            ->greeting('Zdravo!')
            ->line('Hvala na registraciji na portalu Turističke organizacije Grada Teslić. Potvrdite svoju email adresu klikom na dugme ispod.')
            ->action('Potvrdi email adresu', $url)
            ->line('Link vrijedi 7 dana. Ako ste već ulogovani, potvrda je odmah gotova; u suprotnom se prvo prijavite.')
            ->line('Ako niste kreirali nalog, slobodno ignorišite ovaj email.')
            ->salutation('Srdačan pozdrav, Turistička organizacija Grada Teslić');
    }
}
