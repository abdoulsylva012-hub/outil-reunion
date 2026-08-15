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
        User::updateOrCreate(['email' => 'user1@test.com'], [
            'name' => 'Admin User',
            'email' => 'user1@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
        ]);

        User::updateOrCreate(['email' => 'user2@test.com'], [
            'name' => 'Organisateur 1',
            'email' => 'user2@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ORGANISATEUR,
        ]);

        User::updateOrCreate(['email' => 'user3@test.com'], [
            'name' => 'Organisateur 2',
            'email' => 'user3@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ORGANISATEUR,
        ]);

        User::updateOrCreate(['email' => 'user4@test.com'], [
            'name' => 'Participant 1',
            'email' => 'user4@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PARTICIPANT,
        ]);

        User::updateOrCreate(['email' => 'user5@test.com'], [
            'name' => 'Participant 2',
            'email' => 'user5@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PARTICIPANT,
        ]);

        User::updateOrCreate(['email' => 'user6@test.com'], [
            'name' => 'Participant 3',
            'email' => 'user6@test.com',
            'password' => Hash::make('password'),
            'role' => User::ROLE_PARTICIPANT,
        ]);
    }
}
