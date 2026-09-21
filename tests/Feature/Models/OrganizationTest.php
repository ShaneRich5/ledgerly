<?php

use App\Models\Organization;
use App\Models\Place;
use Illuminate\Database\QueryException;

test('an organization has many places', function (): void {
    $organization = Organization::factory()->create();
    Place::factory()->count(2)->for($organization)->create();

    expect($organization->places)->toHaveCount(2);
});

test('deleting an organization deletes its places', function (): void {
    $organization = Organization::factory()->create();
    $place = Place::factory()->for($organization)->create();

    $organization->delete();

    $this->assertDatabaseMissing('places', ['id' => $place->id]);
});

test('slugs are unique across organizations', function (): void {
    Organization::factory()->create(['slug' => 'red-truck-coffee']);

    expect(fn () => Organization::factory()->create(['slug' => 'red-truck-coffee']))
        ->toThrow(QueryException::class);
});
