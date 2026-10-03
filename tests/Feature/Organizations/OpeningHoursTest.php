<?php

use App\Models\Membership;
use App\Models\OpeningHour;
use App\Models\Organization;
use App\Models\Place;
use App\Models\User;

test('a member can open the hours for a location', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $place = Place::factory()->for($organization)->create();
    OpeningHour::factory()->for($place)->create(['day_of_week' => 1]);

    $this->actingAs($user)
        ->get(route('organizations.places.hours.edit', [$organization, $place]))
        ->assertInertia(fn ($page) => $page
            ->component('organizations/places/hours')
            ->where('place.id', $place->id)
            ->has('hours', 1));
});

test('a member can replace a location\'s weekly hours', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $place = Place::factory()->for($organization)->create();

    $response = $this->actingAs($user)->put(
        route('organizations.places.hours.update', [$organization, $place]),
        [
            'hours' => [
                ['day_of_week' => 1, 'is_closed' => false, 'opens_at' => '09:00', 'closes_at' => '17:00'],
                ['day_of_week' => 0, 'is_closed' => true, 'note' => 'Closed Sundays'],
            ],
        ],
    );

    $response->assertRedirect(route('organizations.places.hours.edit', [$organization, $place]));

    expect($place->openingHours()->count())->toBe(2);
    $this->assertDatabaseHas('opening_hours', [
        'place_id' => $place->id,
        'day_of_week' => 0,
        'is_closed' => true,
        'note' => 'Closed Sundays',
    ]);
});

test('saving hours replaces the previous week rather than appending to it', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $place = Place::factory()->for($organization)->create();
    OpeningHour::factory()->for($place)->create(['day_of_week' => 2]);

    $this->actingAs($user)->put(
        route('organizations.places.hours.update', [$organization, $place]),
        ['hours' => [
            ['day_of_week' => 3, 'is_closed' => false, 'opens_at' => '10:00', 'closes_at' => '14:00'],
        ]],
    );

    expect($place->openingHours()->pluck('day_of_week')->all())->toBe([3]);
});

test('a split shift on the same day is allowed', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $place = Place::factory()->for($organization)->create();

    $response = $this->actingAs($user)->put(
        route('organizations.places.hours.update', [$organization, $place]),
        ['hours' => [
            ['day_of_week' => 5, 'is_closed' => false, 'opens_at' => '08:00', 'closes_at' => '12:00'],
            ['day_of_week' => 5, 'is_closed' => false, 'opens_at' => '17:00', 'closes_at' => '21:00'],
        ]],
    );

    $response->assertSessionHasNoErrors();
    expect($place->openingHours()->where('day_of_week', 5)->count())->toBe(2);
});

test('a day cannot be both closed and trading', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $place = Place::factory()->for($organization)->create();

    $response = $this->actingAs($user)->put(
        route('organizations.places.hours.update', [$organization, $place]),
        ['hours' => [
            ['day_of_week' => 1, 'is_closed' => true],
            ['day_of_week' => 1, 'is_closed' => false, 'opens_at' => '09:00', 'closes_at' => '17:00'],
        ]],
    );

    $response->assertSessionHasErrors('hours');
    expect($place->openingHours()->count())->toBe(0);
});

test('closing time must be after opening time', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $place = Place::factory()->for($organization)->create();

    $response = $this->actingAs($user)->put(
        route('organizations.places.hours.update', [$organization, $place]),
        ['hours' => [
            ['day_of_week' => 1, 'is_closed' => false, 'opens_at' => '17:00', 'closes_at' => '09:00'],
        ]],
    );

    $response->assertSessionHasErrors('hours.0.closes_at');
});

test('someone who is not a member cannot update hours', function (): void {
    $outsider = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($organization)->create();
    $place = Place::factory()->for($organization)->create();

    $this->actingAs($outsider)
        ->put(route('organizations.places.hours.update', [$organization, $place]), ['hours' => []])
        ->assertForbidden();
});

test('a place from another organization cannot be reached through this one', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $otherPlace = Place::factory()->create();

    $this->actingAs($user)
        ->get(route('organizations.places.hours.edit', [$organization, $otherPlace]))
        ->assertNotFound();
});
