<?php

use App\Models\Meeting;
use App\Models\Salle;
use App\Models\User;
use App\Notifications\MeetingCreatedNotification;
use Illuminate\Support\Facades\Notification;

it('allows an organizer to create a meeting', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_ORGANISATEUR,
    ]);
    $member = User::factory()->create();
    $salle = Salle::factory()->create();
    Notification::fake();

    $response = $this->actingAs($user)->post(route('reunions.store'), [
        'titre' => 'Réunion de test',
        'agenda' => 'Ordre du jour de test',
        'duration_minutes' => 90,
        'salle_id' => $salle->id,
        'members' => [$member->id],
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertDatabaseHas('reunion', [
        'titre' => 'Réunion de test',
        'agenda' => 'Ordre du jour de test',
        'organizer_id' => $user->id,
        'status' => Meeting::STATUS_DRAFT,
    ]);
    $this->assertDatabaseHas('membre_reunion', [
        'reunion_id' => Meeting::firstWhere('titre', 'Réunion de test')->id,
        'user_id' => $member->id,
    ]);
    Notification::assertSentTo($member, MeetingCreatedNotification::class);
});

it('shows the creation page to administrators and organizers only', function () {
    $organizer = User::factory()->create(['role' => User::ROLE_ORGANISATEUR]);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $participant = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);

    $this->actingAs($organizer)->get(route('reunions.create'))->assertSuccessful();
    $this->actingAs($admin)->get(route('reunions.create'))->assertSuccessful();
    $this->actingAs($participant)->get(route('reunions.create'))->assertForbidden();
});

it('allows an admin to create a meeting', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);
    $member = User::factory()->create();

    $this->actingAs($user)
        ->post(route('reunions.store'), [
            'titre' => 'Réunion admin',
            'agenda' => 'Agenda admin',
            'duration_minutes' => 60,
            'members' => [$member->id],
        ])
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseHas('reunion', [
        'titre' => 'Réunion admin',
        'organizer_id' => $user->id,
        'status' => Meeting::STATUS_DRAFT,
    ]);
});

it('forbids a participant from creating a meeting', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_PARTICIPANT,
    ]);

    $this->actingAs($user)
        ->post(route('reunions.store'), [
            'titre' => 'Réunion interdite',
            'agenda' => 'Agenda interdit',
            'duration_minutes' => 60,
            'members' => [User::factory()->create()->id],
        ])
        ->assertForbidden();
});

it('validates the duration and selected participants', function () {
    $user = User::factory()->create(['role' => User::ROLE_ORGANISATEUR]);

    $this->actingAs($user)
        ->post(route('reunions.store'), [
            'titre' => 'Réunion invalide',
            'duration_minutes' => 10,
            'members' => [],
        ])
        ->assertSessionHasErrors(['duration_minutes', 'members']);
});
