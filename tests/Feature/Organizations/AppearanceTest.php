<?php

use App\Models\Appearance;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Place;
use App\Models\User;

test('a member can add an appearance at a one-off location', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $response = $this->actingAs($user)->post(route('organizations.appearances.store', $organization), [
        'location_name' => 'County fair',
        'starts_at' => now()->addWeek()->format('Y-m-d H:i:s'),
    ]);

    $response->assertRedirect(route('organizations.appearances.index', $organization));

    $this->assertDatabaseHas('appearances', [
        'organization_id' => $organization->id,
        'location_name' => 'County fair',
        'place_id' => null,
    ]);
});

test('an appearance can point at one of the business\'s own locations instead', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $place = Place::factory()->for($organization)->create();

    $response = $this->actingAs($user)->post(route('organizations.appearances.store', $organization), [
        'place_id' => $place->id,
        'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('appearances', [
        'organization_id' => $organization->id,
        'place_id' => $place->id,
    ]);
});

test('an appearance needs either a location name or one of the business\'s own places', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $response = $this->actingAs($user)->post(route('organizations.appearances.store', $organization), [
        'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
    ]);

    $response->assertSessionHasErrors('location_name');
    expect($organization->appearances()->count())->toBe(0);
});

test('a place belonging to another organization cannot be used', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $otherPlace = Place::factory()->create();

    $response = $this->actingAs($user)->post(route('organizations.appearances.store', $organization), [
        'place_id' => $otherPlace->id,
        'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
    ]);

    $response->assertSessionHasErrors('place_id');
});

test('the end time must be after the start time', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $response = $this->actingAs($user)->post(route('organizations.appearances.store', $organization), [
        'location_name' => 'County fair',
        'starts_at' => '2026-06-01 12:00:00',
        'ends_at' => '2026-06-01 10:00:00',
    ]);

    $response->assertSessionHasErrors('ends_at');
});

test('someone who is not a member cannot add an appearance', function (): void {
    $outsider = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($organization)->create();

    $this->actingAs($outsider)
        ->post(route('organizations.appearances.store', $organization), [
            'location_name' => 'Sneaky spot',
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])
        ->assertForbidden();

    expect($organization->appearances()->count())->toBe(0);
});

test('an appearance from another organization cannot be reached through this one', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $otherAppearance = Appearance::factory()->create();

    $this->actingAs($user)
        ->delete(route('organizations.appearances.destroy', [$organization, $otherAppearance]))
        ->assertNotFound();

    $this->assertModelExists($otherAppearance);
});

test('deleting the linked place keeps the appearance on record', function (): void {
    $organization = Organization::factory()->create();
    $place = Place::factory()->for($organization)->create();
    $appearance = Appearance::factory()->for($organization)->create(['place_id' => $place->id]);

    $place->delete();

    expect($appearance->fresh())
        ->not->toBeNull()
        ->place_id->toBeNull();
});

test('only appearances that have not started yet count as upcoming', function (): void {
    $organization = Organization::factory()->create();
    Appearance::factory()->past()->for($organization)->create();
    $upcoming = Appearance::factory()->for($organization)->create();

    $result = $organization->appearances()->upcoming()->get();

    expect($result->pluck('id')->all())->toBe([$upcoming->id]);
});
