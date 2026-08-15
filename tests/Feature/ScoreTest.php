<?php

use App\Models\Horaire;
use App\Models\Meeting;
use App\Models\Reservation;
use App\Models\User;
use App\Services\SlotScoringService;
use Carbon\Carbon;

it('calculates slot score correctly with known data', function () {
    $scoringService = app(SlotScoringService::class);

    // Créer une réunion
    $organizer = User::factory()->create(['role' => User::ROLE_ORGANISATEUR]);
    $meeting = Meeting::factory()->create(['organizer_id' => $organizer->id]);

    // Créer des participants
    $participant1 = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);
    $participant2 = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);
    $participant3 = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);

    // Ajouter tous les participants à la réunion
    // L'organisateur et participant1 sont "required", participant2 et participant3 sont "optional"
    $meeting->members()->attach([
        $organizer->id => ['role' => 'required'],
        $participant1->id => ['role' => 'required'],
        $participant2->id => ['role' => 'optional'],
        $participant3->id => ['role' => 'optional'],
    ]);

    // Créer un créneau
    $startTime = Carbon::now()->addDays(5)->setHour(9)->setMinute(0);
    $endTime = $startTime->clone()->addHour();

    $slot = Horaire::factory()->create([
        'reunion_id' => $meeting->id,
        'debut_a' => $startTime,
        'termine_a' => $endTime,
    ]);

    // Créer les votes:
    // organizer (required) -> ok (compte 2x) = 6
    // participant1 (required) -> ok (compte 2x) = 6
    // participant2 (optional) -> si_besoin (compte 1x) = 1
    // participant3 (optional) -> indispo (compte 1x) = -1
    // Total: 6 + 6 + 1 - 1 = 12

    Reservation::factory()->create([
        'reunion_id' => $meeting->id,
        'horaire_id' => $slot->id,
        'user_id' => $organizer->id,
        'vote' => 'ok',
    ]);

    Reservation::factory()->create([
        'reunion_id' => $meeting->id,
        'horaire_id' => $slot->id,
        'user_id' => $participant1->id,
        'vote' => 'ok',
    ]);

    Reservation::factory()->create([
        'reunion_id' => $meeting->id,
        'horaire_id' => $slot->id,
        'user_id' => $participant2->id,
        'vote' => 'si_besoin',
    ]);

    Reservation::factory()->create([
        'reunion_id' => $meeting->id,
        'horaire_id' => $slot->id,
        'user_id' => $participant3->id,
        'vote' => 'indispo',
    ]);

    // Calculer le score
    $score = $scoringService->score($slot);

    // Vérifier : 3 * (2 + 2) + 1 * 1 - 1 * 1 = 3 * 4 + 1 - 1 = 12
    expect($score)->toBe(12);
});

it('counts required ok votes correctly', function () {
    $scoringService = app(SlotScoringService::class);

    // Créer une réunion
    $organizer = User::factory()->create(['role' => User::ROLE_ORGANISATEUR]);
    $meeting = Meeting::factory()->create(['organizer_id' => $organizer->id]);

    // Créer des participants
    $required1 = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);
    $required2 = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);
    $optional1 = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);

    // Ajouter participants avec rôles définis
    $meeting->members()->attach([
        $required1->id => ['role' => 'required'],
        $required2->id => ['role' => 'required'],
        $optional1->id => ['role' => 'optional'],
    ]);

    // Créer un créneau
    $slot = Horaire::factory()->create(['reunion_id' => $meeting->id]);

    // Créer les votes:
    // required1 -> ok ✓
    // required2 -> si_besoin ✗
    // optional1 -> ok ✗ (n'est pas required)

    Reservation::factory()->create([
        'reunion_id' => $meeting->id,
        'horaire_id' => $slot->id,
        'user_id' => $required1->id,
        'vote' => 'ok',
    ]);

    Reservation::factory()->create([
        'reunion_id' => $meeting->id,
        'horaire_id' => $slot->id,
        'user_id' => $required2->id,
        'vote' => 'si_besoin',
    ]);

    Reservation::factory()->create([
        'reunion_id' => $meeting->id,
        'horaire_id' => $slot->id,
        'user_id' => $optional1->id,
        'vote' => 'ok',
    ]);

    // Vérifier le compte de required ok
    $requiredOk = $scoringService->countRequiredOk($slot);
    expect($requiredOk)->toBe(1); // Seul required1 a voté ok
});

it('calculates zero score when all votes are indispo', function () {
    $scoringService = app(SlotScoringService::class);

    // Créer une réunion
    $organizer = User::factory()->create(['role' => User::ROLE_ORGANISATEUR]);
    $meeting = Meeting::factory()->create(['organizer_id' => $organizer->id]);

    // Créer des participants
    $participant1 = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);
    $participant2 = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);

    // Ajouter participants
    $meeting->members()->attach([
        $participant1->id => ['role' => 'optional'],
        $participant2->id => ['role' => 'optional'],
    ]);

    // Créer un créneau
    $slot = Horaire::factory()->create(['reunion_id' => $meeting->id]);

    // Tous les participants votent indispo
    Reservation::factory()->create([
        'reunion_id' => $meeting->id,
        'horaire_id' => $slot->id,
        'user_id' => $participant1->id,
        'vote' => 'indispo',
    ]);

    Reservation::factory()->create([
        'reunion_id' => $meeting->id,
        'horaire_id' => $slot->id,
        'user_id' => $participant2->id,
        'vote' => 'indispo',
    ]);

    // Calculer le score
    $score = $scoringService->score($slot);

    // Score: -1 + -1 = -2
    expect($score)->toBe(-2);
});
