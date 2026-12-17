<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $eventStart = fake()->dateTimeBetween('now', '+1 year');
        $eventEnd = (clone $eventStart)->modify(
            '+' . fake()->numberBetween(1, 72) . ' hours'
        );

        return [
            'description' => fake()->sentence(),
            'event_start' => $eventStart,
            'event_end' => $eventEnd,
            'user_id' => User::factory(),
            'organisation_id' => Organisation::factory(),
        ];
    }
}
