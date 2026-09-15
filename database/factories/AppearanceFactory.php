<?php

namespace Database\Factories;

use App\Models\Appearance;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appearance>
 */
class AppearanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('now', '+3 weeks');

        return [
            'organization_id' => Organization::factory(),
            'location_name' => fake()->city().' farmers market',
            'starts_at' => $startsAt,
            'ends_at' => (clone $startsAt)->modify('+4 hours'),
            'notes' => null,
        ];
    }

    /**
     * Indicate that the appearance already happened.
     */
    public function past(): static
    {
        return $this->state(function (array $attributes): array {
            $startsAt = fake()->dateTimeBetween('-3 weeks', '-1 week');

            return [
                'starts_at' => $startsAt,
                'ends_at' => (clone $startsAt)->modify('+4 hours'),
            ];
        });
    }
}
