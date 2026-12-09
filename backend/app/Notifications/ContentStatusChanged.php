<?php

namespace App\Notifications;

use App\Enums\ContentStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContentStatusChanged extends Notification
{
    use Queueable;

    public function __construct(public Model $content, public bool $izmjene = false) {}

    public function via(object $notifiable): array
    {
        return ($notifiable->obavijesti_status ?? true) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $naslov = (string) ($this->content->naslov ?: 'Vaš sadržaj');
        $potpis = 'Srdačan pozdrav, Turistička organizacija Grada Teslić';

        if ($this->content->status === ContentStatus::Objavljeno) {
            return (new MailMessage)
                ->subject($this->izmjene ? 'Izmjene su odobrene' : 'Sadržaj je objavljen')
                ->greeting('Dobra vijest!')
                ->line($this->izmjene
                    ? "Izmjene sadržaja „{$naslov}” su odobrene i sada su vidljive na sajtu."
                    : "Vaš sadržaj „{$naslov}” je odobren i objavljen na platformi.")
                ->salutation($potpis);
        }

        if ($this->content->status === ContentStatus::Odbijeno) {
            return (new MailMessage)
                ->subject('Sadržaj je odbijen')
                ->greeting('Obavijest')
                ->line("Vaš sadržaj „{$naslov}” nije odobren za objavu.")
                ->line('Razlog: '.($this->content->rejection_reason ?: 'nije naveden'))
                ->salutation($potpis);
        }

        return (new MailMessage)
            ->subject('Sadržaj je vraćen na doradu')
            ->greeting('Obavijest')
            ->line("Vaš sadržaj „{$naslov}” je vraćen na doradu.")
            ->line('Razlog: '.($this->content->rejection_reason ?: 'nije naveden'))
            ->line('Razlog vidite i u svom nalogu. Doradite sadržaj i ponovo ga pošaljite na odobrenje.')
            ->salutation($potpis);
    }
}
