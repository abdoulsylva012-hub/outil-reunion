<?php

namespace App\Mail;

use App\Models\Meeting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MeetingReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Meeting $meeting,
        public readonly string $reminderType, // '24h' or '1h'
    ) {
    }

    public function envelope(): Envelope
    {
        $timeLabel = $this->reminderType === '24h' ? '24 heures' : '1 heure';
        return new Envelope(
            subject: "Rappel : {$this->meeting->titre} (dans {$timeLabel})",
        );
    }

    public function content(): Content
    {
        $timeLabel = $this->reminderType === '24h' ? '24 heures' : '1 heure';
        
        $salleInfo = '';
        if ($this->meeting->salle) {
            $salleInfo = $this->meeting->salle->nom;
            if ($this->meeting->salle->localisation) {
                $salleInfo .= ', ' . $this->meeting->salle->localisation;
            }
        } else {
            $salleInfo = 'À confirmer';
        }

        $startTime = $this->meeting->finalSlot 
            ? $this->meeting->finalSlot->debut_a->format('d/m/Y H:i')
            : 'À confirmer';

        $detailsUrl = route('reunions.confirm.page', $this->meeting);

        return new Content(
            view: 'emails.meeting-reminder',
            with: [
                'meeting' => $this->meeting,
                'timeLabel' => $timeLabel,
                'salleInfo' => $salleInfo,
                'startTime' => $startTime,
                'detailsUrl' => $detailsUrl,
            ],
        );
    }
}
