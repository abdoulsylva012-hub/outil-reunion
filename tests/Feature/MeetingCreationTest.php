<?php

use App\Models\Meeting;
use App\Models\User;

it('allows an organizer to create a meeting', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_ORGANISATEUR,
    ]);

    $response = $this->actingAs($user)->post(route('reunions.store'), [
        'titre' => 'Réunion de test',
        'agenda' => 'Ordre du jour de test',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertDatabaseHas('reunion', [
        'titre' => 'Réunion de test',
        'agenda' => 'Ordre du jour de test',
        'organizer_id' => $user->id,
        'status' => Meeting::STATUS_DRAFT,
    ]);
});

it('allows an admin to create a meeting', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);

    $this->actingAs($user)
        ->post(route('reunions.store'), [
            'titre' => 'Réunion admin',
            'agenda' => 'Agenda admin',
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
        ])
        ->assertForbidden();
});
