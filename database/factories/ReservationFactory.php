<?php

namespace Database\Factories;

use App\Models\Horaire;
use App\Models\Meeting;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        return [
            'reunion_id' => Meeting::factory(),
            'horaire_id' => Horaire::factory(),
            'user_id' => User::factory(),
            'vote' => fake()->randomElement(['ok', 'si_besoin', 'indispo']),
        ];
    }

    public function ok(): static
    {
        return $this->state(fn (array $attributes) => [
            'vote' => 'ok',
        ]);
    }

    public function ifNeeded(): static
    {
        return $this->state(fn (array $attributes) => [
            'vote' => 'si_besoin',
        ]);
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => [
            'vote' => 'indispo',
        ]);
    }
}
