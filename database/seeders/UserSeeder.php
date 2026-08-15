<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin User',
            'email' => 'user1@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
        ]);

        // Organisateurs
        User::create([
            'name' => 'Organisateur 1',
            'email' => 'user2@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ORGANISATEUR,
        ]);

        User::create([
            'name' => 'Organisateur 2',
            'email' => 'user3@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ORGANISATEUR,
        ]);

        // Participants
        User::create([
            'name' => 'Participant 1',
            'email' => 'user4@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PARTICIPANT,
        ]);

        User::create([
            'name' => 'Participant 2',
            'email' => 'user5@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PARTICIPANT,
        ]);

        User::create([
            'name' => 'Participant 3',
            'email' => 'user6@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PARTICIPANT,
        ]);
    }
}
