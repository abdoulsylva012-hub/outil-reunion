<?php

namespace App\Http\Controllers;

use App\Models\Meeting;
use Carbon\Carbon;

class IcsController extends Controller
{
    /**
     * Télécharge la réunion en tant que fichier .ics
     */
    public function download(Meeting $meeting)
    {
        // Vérifier que la réunion est confirmée et a un créneau final
        abort_unless($meeting->finalSlot, 404, 'Cette réunion n\'a pas de créneau final confirmé.');

        // Récupérer les informations de la réunion
        $meeting->load(['finalSlot', 'salle', 'members', 'organizer']);

        // Générer le contenu iCalendar manuellement
        $icsContent = $this->generateIcs($meeting);

        return response($icsContent, 200)
            ->header('Content-Type', 'text/calendar; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="reunion-' . $meeting->id . '.ics"');
    }

    /**
     * Génère le contenu du fichier .ics
     */
    private function generateIcs(Meeting $meeting): string
    {
        // Formater les dates au format iCalendar (YYYYMMDDTHHMMSSZ)
        $dtStart = Carbon::parse($meeting->finalSlot->debut_a)->utc()->format('Ymd\THis\Z');
        $dtEnd = Carbon::parse($meeting->finalSlot->termine_a)->utc()->format('Ymd\THis\Z');

        // Créer l'UID unique
        $uid = 'reunion-' . $meeting->id . '@outil-reunion.local';

        // Échapper les valeurs textuelles
        $summary = $this->escapeText($meeting->titre);
        $description = $this->escapeText($meeting->agenda ?? 'Pas d\'agenda fourni');

        // Créer la location
        $location = '';
        if ($meeting->salle) {
            $location = $this->escapeText($meeting->salle->nom);
            if ($meeting->salle->localisation) {
                $location .= ', ' . $this->escapeText($meeting->salle->localisation);
            }
        }

        // Construire le contenu iCalendar
        $ics = "BEGIN:VCALENDAR\r\n";
        $ics .= "VERSION:2.0\r\n";
        $ics .= "PRODID:-//Outil Réunion//FR\r\n";
        $ics .= "CALSCALE:GREGORIAN\r\n";
        $ics .= "METHOD:PUBLISH\r\n";
        $ics .= "X-WR-CALNAME:Réunions\r\n";
        $ics .= "X-WR-TIMEZONE:UTC\r\n";

        // Ajouter l'événement
        $ics .= "BEGIN:VEVENT\r\n";
        $ics .= "UID:{$uid}\r\n";
        $ics .= "DTSTAMP:" . now()->format('Ymd\THis\Z') . "\r\n";
        $ics .= "DTSTART:{$dtStart}\r\n";
        $ics .= "DTEND:{$dtEnd}\r\n";
        $ics .= "SUMMARY:{$summary}\r\n";
        $ics .= "DESCRIPTION:{$description}\r\n";

        // Ajouter la localisation
        if ($location) {
            $ics .= "LOCATION:{$location}\r\n";
        }

        // Ajouter les participants
        $attendees = [];
        
        // Ajouter l'organisateur
        if ($meeting->organizer) {
            $attendees[$meeting->organizer->email] = $meeting->organizer->name;
        }

        // Ajouter les membres
        foreach ($meeting->members as $member) {
            $attendees[$member->email] = $member->name;
        }

        // Écrire les attendees
        foreach ($attendees as $email => $name) {
            $escapedName = $this->escapeText($name);
            $ics .= "ATTENDEE;CN={$escapedName}:mailto:{$email}\r\n";
        }

        $ics .= "CREATED:" . now()->format('Ymd\THis\Z') . "\r\n";
        $ics .= "LAST-MODIFIED:" . now()->format('Ymd\THis\Z') . "\r\n";
        $ics .= "SEQUENCE:0\r\n";
        $ics .= "STATUS:CONFIRMED\r\n";
        $ics .= "TRANSP:OPAQUE\r\n";
        $ics .= "END:VEVENT\r\n";

        $ics .= "END:VCALENDAR\r\n";

        return $ics;
    }

    /**
     * Échappe le texte pour iCalendar
     */
    private function escapeText(string $text): string
    {
        return str_replace(["\r\n", "\n", ",", ";", "\\"], ["\n", "\n", "\\,", "\\;", "\\\\"], $text);
    }
}
