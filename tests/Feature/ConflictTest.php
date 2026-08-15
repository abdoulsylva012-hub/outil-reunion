<?php

use App\Models\Horaire;
use App\Models\Meeting;
use App\Models\Salle;
use App\Models\User;
use Carbon\Carbon;

it('prevents meeting confirmation if room is already booked on same timeframe', function () {
    // Créer une salle
    $room = Salle::factory()->create(['capacite' => 20]);

    // Créer deux réunions
    $organizer1 = User::factory()->create(['role' => User::ROLE_ORGANISATEUR]);
    $organizer2 = User::factory()->create(['role' => User::ROLE_ORGANISATEUR]);
    $participant = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);

    $meeting1 = Meeting::factory()->confirmed()->create([
        'organizer_id' => $organizer1->id,
        'salle_id' => $room->id,
        'status' => Meeting::STATUS_CONFIRMED,
    ]);

    $meeting2 = Meeting::factory()->voting()->create([
        'organizer_id' => $organizer2->id,
        'status' => Meeting::STATUS_VOTING,
    ]);

    // Ajouter participant à meeting2
    $meeting2->members()->attach([$organizer2->id, $participant->id]);

    // Créer des créneaux pour meeting1 (09:00-10:00)
    $startTime1 = Carbon::now()->addDays(5)->setHour(9)->setMinute(0);
    $endTime1 = $startTime1->clone()->addHour();

    $slot1 = Horaire::factory()->create([
        'reunion_id' => $meeting1->id,
        'debut_a' => $startTime1,
        'termine_a' => $endTime1,
    ]);

    // Créer des créneaux pour meeting2 avec chevauchement (09:30-10:30)
    $startTime2 = $startTime1->clone()->addMinutes(30); // 09:30
    $endTime2 = $startTime2->clone()->addHour(); // 10:30

    $slot2 = Horaire::factory()->create([
        'reunion_id' => $meeting2->id,
        'debut_a' => $startTime2,
        'termine_a' => $endTime2,
    ]);

    // Créer les votes pour meeting2
    $meeting2->members()->get()->each(function ($member) use ($meeting2, $slot2) {
        \App\Models\Reservation::factory()->create([
            'reunion_id' => $meeting2->id,
            'horaire_id' => $slot2->id,
            'user_id' => $member->id,
            'vote' => 'ok',
        ]);
    });

    // Essayer de confirmer meeting2 avec la même salle
    $response = $this->actingAs($organizer2)->postJson(route('reunions.confirm', $meeting2), [
        'horaire_id' => $slot2->id,
        'salle_id' => $room->id,
    ]);

    // Vérifier que la confirmation est refusée (422)
    $response->assertStatus(422);
    $response->assertJsonPath('message', fn ($message) => 
        str_contains($message, 'n\'est pas disponible')
    );

    // Vérifier que meeting2 est toujours en vote
    $meeting2->refresh();
    expect($meeting2->status)->toBe(Meeting::STATUS_VOTING);
});

it('allows meeting confirmation if room is available at different timeframe', function () {
    // Créer une salle
    $room = Salle::factory()->create(['capacite' => 20]);

    // Créer deux réunions
    $organizer1 = User::factory()->create(['role' => User::ROLE_ORGANISATEUR]);
    $organizer2 = User::factory()->create(['role' => User::ROLE_ORGANISATEUR]);
    $participant = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);

    $meeting1 = Meeting::factory()->confirmed()->create([
        'organizer_id' => $organizer1->id,
        'salle_id' => $room->id,
        'status' => Meeting::STATUS_CONFIRMED,
    ]);

    $meeting2 = Meeting::factory()->voting()->create([
        'organizer_id' => $organizer2->id,
        'status' => Meeting::STATUS_VOTING,
    ]);

    // Ajouter participants
    $meeting2->members()->attach([$organizer2->id, $participant->id]);

    // Créer des créneaux pour meeting1 (09:00-10:00)
    $startTime1 = Carbon::now()->addDays(5)->setHour(9)->setMinute(0);
    $endTime1 = $startTime1->clone()->addHour();

    $slot1 = Horaire::factory()->create([
        'reunion_id' => $meeting1->id,
        'debut_a' => $startTime1,
        'termine_a' => $endTime1,
    ]);

    // Créer des créneaux pour meeting2 SANS chevauchement (14:00-15:00)
    $startTime2 = $startTime1->clone()->setHour(14)->setMinute(0);
    $endTime2 = $startTime2->clone()->addHour();

    $slot2 = Horaire::factory()->create([
        'reunion_id' => $meeting2->id,
        'debut_a' => $startTime2,
        'termine_a' => $endTime2,
    ]);

    // Créer les votes pour meeting2
    $meeting2->members()->get()->each(function ($member) use ($meeting2, $slot2) {
        \App\Models\Reservation::factory()->create([
            'reunion_id' => $meeting2->id,
            'horaire_id' => $slot2->id,
            'user_id' => $member->id,
            'vote' => 'ok',
        ]);
    });

    // Essayer de confirmer meeting2 avec la même salle
    $response = $this->actingAs($organizer2)->postJson(route('reunions.confirm', $meeting2), [
        'horaire_id' => $slot2->id,
        'salle_id' => $room->id,
    ]);

    // Vérifier que la confirmation réussit (302 redirect)
    $response->assertRedirect(route('dashboard'));

    // Vérifier que meeting2 est maintenant confirmée
    $meeting2->refresh();
    expect($meeting2->status)->toBe(Meeting::STATUS_CONFIRMED);
    expect($meeting2->salle_id)->toBe($room->id);
    expect($meeting2->final_slot_id)->toBe($slot2->id);
});
