<?php

namespace Database\Factories;

use App\Models\OpeningHour;
use App\Models\Place;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OpeningHour>
 */
class OpeningHourFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'place_id' => Place::factory(),
            'day_of_week' => fake()->numberBetween(0, 6),
            'opens_at' => '09:00:00',
            'closes_at' => '17:00:00',
            'is_closed' => false,
            'note' => null,
        ];
    }

    /**
     * Indicate that the place does not trade on this day.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'opens_at' => null,
            'closes_at' => null,
            'is_closed' => true,
        ]);
    }
}
