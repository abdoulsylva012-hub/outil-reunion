<?php

namespace App\Notifications;

use App\Models\Meeting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MeetingCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Meeting $meeting) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $organizer = $this->meeting->organizer?->name ?? 'L’organisateur';
        $location = $this->meeting->salle?->nom ?? 'Lieu à confirmer';

        return (new MailMessage)
            ->subject("Invitation à la réunion : {$this->meeting->titre}")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("{$organizer} vous a ajouté(e) à une nouvelle réunion.")
            ->line("**{$this->meeting->titre}**")
            ->line("Durée prévue : {$this->meeting->duration_minutes} minutes")
            ->line("Lieu : {$location}")
            ->line('Vous recevrez bientôt les créneaux proposés afin d’indiquer vos disponibilités.');
    }
}
