<?php

use App\Models\Horaire;
use App\Models\Meeting;
use App\Models\Salle;
use App\Models\User;
use Carbon\Carbon;

it('generates valid ics file for confirmed meeting', function () {
    // Créer une salle
    $room = Salle::factory()->create([
        'nom' => 'Salle Réunion',
        'localisation' => 'Bâtiment A',
    ]);

    // Créer un organisateur et des participants
    $organizer = User::factory()->create([
        'name' => 'Organisateur Test',
        'email' => 'organizer@test.com',
        'role' => User::ROLE_ORGANISATEUR,
    ]);

    $participant1 = User::factory()->create([
        'name' => 'Participant 1',
        'email' => 'participant1@test.com',
        'role' => User::ROLE_PARTICIPANT,
    ]);

    $participant2 = User::factory()->create([
        'name' => 'Participant 2',
        'email' => 'participant2@test.com',
        'role' => User::ROLE_PARTICIPANT,
    ]);

    // Créer une réunion confirmée
    $startTime = Carbon::now()->addDays(10)->setHour(14)->setMinute(0);
    $endTime = $startTime->clone()->addHour();

    $meeting = Meeting::factory()->confirmed()->create([
        'titre' => 'Réunion Importante',
        'agenda' => 'Discussion stratégique Q3',
        'organizer_id' => $organizer->id,
        'salle_id' => $room->id,
        'status' => Meeting::STATUS_CONFIRMED,
    ]);

    // Créer le créneau final
    $finalSlot = Horaire::factory()->create([
        'reunion_id' => $meeting->id,
        'debut_a' => $startTime,
        'termine_a' => $endTime,
    ]);

    // Assigner le créneau final à la réunion
    $meeting->final_slot_id = $finalSlot->id;
    $meeting->save();

    // Ajouter les participants
    $meeting->members()->attach([
        $participant1->id,
        $participant2->id,
    ]);

    // Appeler l'endpoint de téléchargement .ics
    $response = $this->actingAs($organizer)->get(
        route('reunions.download-ics', $meeting)
    );

    // Vérifier le statut et le content-type
    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'text/calendar; charset=utf-8');

    // Récupérer le contenu du fichier
    $icsContent = $response->getContent();

    // Vérifier qu'il contient les éléments clés du fichier .ics
    $this->assertStringContainsString('BEGIN:VCALENDAR', $icsContent);
    $this->assertStringContainsString('END:VCALENDAR', $icsContent);
    $this->assertStringContainsString('BEGIN:VEVENT', $icsContent);
    $this->assertStringContainsString('END:VEVENT', $icsContent);

    // Vérifier SUMMARY (titre)
    $this->assertStringContainsString('SUMMARY:Réunion Importante', $icsContent);

    // Vérifier DESCRIPTION (agenda)
    $this->assertStringContainsString('Discussion stratégique Q3', $icsContent);

    // Vérifier DTSTART et DTEND (dates)
    $this->assertStringContainsString('DTSTART', $icsContent);
    $this->assertStringContainsString('DTEND', $icsContent);

    // Vérifier LOCATION (salle)
    $this->assertStringContainsString('LOCATION:' . $room->nom . ', ' . $room->localisation, $icsContent);

    // Vérifier ATTENDEE (participants)
    $this->assertStringContainsString('mailto:organizer@test.com', $icsContent);
    $this->assertStringContainsString('mailto:participant1@test.com', $icsContent);
    $this->assertStringContainsString('mailto:participant2@test.com', $icsContent);
});

it('rejects ics download for unconfirmed meeting', function () {
    // Créer un organisateur
    $organizer = User::factory()->create([
        'role' => User::ROLE_ORGANISATEUR,
    ]);

    // Créer une réunion en vote (pas confirmée)
    $meeting = Meeting::factory()->voting()->create([
        'organizer_id' => $organizer->id,
        'final_slot_id' => null, // Pas de créneau final
        'status' => Meeting::STATUS_VOTING,
    ]);

    // Essayer de télécharger le fichier .ics
    $response = $this->actingAs($organizer)->get(
        route('reunions.download-ics', $meeting)
    );

    // Vérifier que l'accès est refusé (404)
    $response->assertStatus(404);
});

it('ics file has correct date format in DTSTART and DTEND', function () {
    // Créer une salle
    $room = Salle::factory()->create();

    // Créer un organisateur
    $organizer = User::factory()->create([
        'email' => 'test@example.com',
        'role' => User::ROLE_ORGANISATEUR,
    ]);

    // Créer une réunion confirmée avec un créneau spécifique
    $startTime = Carbon::parse('2026-09-15 10:30:00');
    $endTime = Carbon::parse('2026-09-15 11:30:00');

    $meeting = Meeting::factory()->confirmed()->create([
        'titre' => 'Test Horaire',
        'organizer_id' => $organizer->id,
        'salle_id' => $room->id,
    ]);

    $finalSlot = Horaire::factory()->create([
        'reunion_id' => $meeting->id,
        'debut_a' => $startTime,
        'termine_a' => $endTime,
    ]);

    $meeting->final_slot_id = $finalSlot->id;
    $meeting->save();

    // Ajouter l'organisateur en tant que participant
    $meeting->members()->attach([$organizer->id]);

    // Récupérer le fichier .ics
    $response = $this->actingAs($organizer)->get(
        route('reunions.download-ics', $meeting)
    );

    $icsContent = $response->getContent();

    // Vérifier que les dates sont présentes dans le format iCalendar
    // (format: YYYYMMDDTHHMMSSZ pour UTC)
    $this->assertStringContainsString('DTSTART', $icsContent);
    $this->assertStringContainsString('DTEND', $icsContent);
    $this->assertStringNotContainsString('DTSTART:2026-09-15', $icsContent); // Pas de format tiret
});
