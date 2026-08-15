<?php

namespace App\Notifications;

use App\Models\Meeting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;


class MeetingPublishedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Meeting $meeting,
        public readonly array $horaireList,
        public readonly string $voteUrl,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $horairesHtml = collect($this->horaireList)
            ->map(fn ($h) => e((string) $h))
            ->implode('<br>');

        return (new MailMessage())
            ->subject("Réunion : vote ouvert - {$this->meeting->titre}")
            ->greeting('Bonjour !')
            ->line("La réunion est passée en mode vote :")
            ->line("**{$this->meeting->titre}**")
            ->line('Créneaux proposés :')
            ->line(new \Illuminate\Support\HtmlString($horairesHtml))
            ->line('Vous pouvez voter ici :')
            ->action('Voter', $this->voteUrl);

    }
}

