<?php

namespace Database\Factories;

use App\Models\Meeting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Meeting>
 */
class MeetingFactory extends Factory
{
    protected $model = Meeting::class;

    public function definition(): array
    {
        return [
            'titre' => fake()->sentence(),
            'agenda' => fake()->paragraph(),
            'organizer_id' => User::factory(),
            'duration_minutes' => fake()->numberBetween(30, 120),
            'status' => Meeting::STATUS_DRAFT,
            'deadline_vote' => now()->addDays(3),
            'salle_id' => null,
            'final_slot_id' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Meeting::STATUS_CONFIRMED,
        ]);
    }

    public function voting(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Meeting::STATUS_VOTING,
        ]);
    }
}
