<?php

use App\Enums\PlaceType;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Place;
use App\Models\User;

test('a member can add a location', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $response = $this->actingAs($user)->post(route('organizations.places.store', $organization), [
        'name' => 'Downtown storefront',
        'type' => PlaceType::Physical->value,
        'address_line1' => '123 Main St',
        'city' => 'Portland',
        'state' => 'OR',
        'country' => 'US',
        'timezone' => 'America/Los_Angeles',
    ]);

    $response->assertRedirect(route('organizations.places.index', $organization));

    $this->assertDatabaseHas('places', [
        'organization_id' => $organization->id,
        'name' => 'Downtown storefront',
        'city' => 'Portland',
    ]);
});

test('a popup location can be added without an address', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $response = $this->actingAs($user)->post(route('organizations.places.store', $organization), [
        'name' => 'Saturday market',
        'type' => PlaceType::Popup->value,
        'notes' => 'Look for the red truck',
    ]);

    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('places', [
        'organization_id' => $organization->id,
        'type' => PlaceType::Popup->value,
        'address_line1' => null,
    ]);
});

test('an unknown place type is rejected', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $response = $this->actingAs($user)->post(route('organizations.places.store', $organization), [
        'name' => 'Somewhere',
        'type' => 'spaceship',
    ]);

    $response->assertSessionHasErrors('type');
    expect($organization->places()->count())->toBe(0);
});

test('an invalid timezone is rejected', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $response = $this->actingAs($user)->post(route('organizations.places.store', $organization), [
        'name' => 'Somewhere',
        'type' => PlaceType::Physical->value,
        'timezone' => 'Mars/Olympus_Mons',
    ]);

    $response->assertSessionHasErrors('timezone');
});

test('promoting a location to the main one demotes the previous main location', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $wasPrimary = Place::factory()->primary()->for($organization)->create();
    $newPrimary = Place::factory()->for($organization)->create();

    $this->actingAs($user)->patch(route('organizations.places.update', [$organization, $newPrimary]), [
        'name' => $newPrimary->name,
        'type' => PlaceType::Physical->value,
        'is_primary' => true,
    ]);

    expect($newPrimary->fresh()->is_primary)->toBeTrue()
        ->and($wasPrimary->fresh()->is_primary)->toBeFalse();
});

test('someone who is not a member cannot add a location', function (): void {
    $outsider = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($organization)->create();

    $this->actingAs($outsider)
        ->post(route('organizations.places.store', $organization), [
            'name' => 'Sneaky spot',
            'type' => PlaceType::Physical->value,
        ])
        ->assertForbidden();

    expect($organization->places()->count())->toBe(0);
});

test('a location from another organization cannot be reached through this one', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $otherPlace = Place::factory()->create();

    $this->actingAs($user)
        ->delete(route('organizations.places.destroy', [$organization, $otherPlace]))
        ->assertNotFound();

    $this->assertModelExists($otherPlace);
});
