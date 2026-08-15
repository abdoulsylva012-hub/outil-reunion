<?php

namespace Database\Factories;

use App\Models\Horaire;
use App\Models\Meeting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Horaire>
 */
class HoraireFactory extends Factory
{
    protected $model = Horaire::class;

    public function definition(): array
    {
        $debut = fake()->dateTimeBetween('+1 days', '+30 days');
        $termine = clone $debut;
        $termine->modify('+1 hour');

        return [
            'reunion_id' => Meeting::factory(),
            'debut_a' => $debut,
            'termine_a' => $termine,
        ];
    }
}
