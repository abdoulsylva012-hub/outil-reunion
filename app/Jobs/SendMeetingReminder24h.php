<?php

namespace App\Jobs;

use App\Mail\MeetingReminderMail;
use App\Models\Meeting;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendMeetingReminder24h implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        // Récupérer toutes les réunions confirmées avec leur créneau final
        $meetings = Meeting::where('status', Meeting::STATUS_CONFIRMED)
            ->with(['finalSlot', 'members', 'organizer', 'salle'])
            ->get();

        // Calculer la fenêtre de temps (24h ± 5 minutes pour éviter les doublons)
        $now = Carbon::now('UTC');
        $start = $now->clone()->addHours(24)->subMinutes(5);
        $end = $now->clone()->addHours(24)->addMinutes(5);

        foreach ($meetings as $meeting) {
            // Vérifier que le créneau final existe et est dans la bonne fenêtre
            if (!$meeting->finalSlot) {
                continue;
            }

            $startTime = Carbon::parse($meeting->finalSlot->debut_a, 'UTC');

            // Vérifier si la réunion commence dans ~24h
            if ($startTime->between($start, $end)) {
                // Envoyer l'email à chaque participant
                $recipients = $meeting->members->pluck('email')->toArray();
                
                // Ajouter l'organisateur
                if ($meeting->organizer) {
                    $recipients[] = $meeting->organizer->email;
                }

                // Supprimer les doublons
                $recipients = array_unique($recipients);

                foreach ($recipients as $email) {
                    Mail::to($email)->queue(new MeetingReminderMail($meeting, '24h'));
                }
            }
        }
    }
}
