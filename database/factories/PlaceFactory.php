<?php

namespace Database\Factories;

use App\Enums\PlaceType;
use App\Models\Organization;
use App\Models\Place;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Place>
 */
class PlaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->streetName().' location',
            'type' => PlaceType::Physical,
            'address_line1' => fake()->streetAddress(),
            'address_line2' => null,
            'city' => fake()->city(),
            'state' => fake()->randomElement(['CA', 'NY', 'TX', 'WA', 'OR']),
            'postal_code' => fake()->postcode(),
            'country' => 'US',
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'timezone' => 'America/New_York',
            'notes' => null,
            'is_primary' => false,
        ];
    }

    /**
     * Indicate that the place is the organization's main location.
     */
    public function primary(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_primary' => true,
        ]);
    }

    /**
     * Indicate that the place is a pop-up with no fixed address.
     */
    public function popup(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Saturday farmers market',
            'type' => PlaceType::Popup,
            'address_line1' => null,
            'address_line2' => null,
            'city' => fake()->city(),
            'state' => fake()->randomElement(['CA', 'NY', 'TX', 'WA', 'OR']),
            'postal_code' => null,
            'notes' => 'Look for the red truck near the east entrance.',
        ]);
    }

    /**
     * Indicate that the place is an online-only presence.
     */
    public function online(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Online store',
            'type' => PlaceType::Online,
            'address_line1' => null,
            'address_line2' => null,
            'city' => null,
            'state' => null,
            'postal_code' => null,
            'country' => null,
            'latitude' => null,
            'longitude' => null,
        ]);
    }
}
