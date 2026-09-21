<?php

use App\Enums\PlaceType;
use App\Models\OpeningHour;
use App\Models\Place;

test('a place belongs to an organization', function (): void {
    $place = Place::factory()->create();

    expect($place->organization)->not->toBeNull();
});

test('a place is a physical location by default', function (): void {
    $place = Place::factory()->create();

    expect($place->type)->toBe(PlaceType::Physical);
});

test('a pop-up place describes where to find it instead of a street address', function (): void {
    $place = Place::factory()->popup()->create();

    expect($place->fresh())
        ->type->toBe(PlaceType::Popup)
        ->address_line1->toBeNull()
        ->notes->toBe('Look for the red truck near the east entrance.');
});

test('an online place needs no address at all', function (): void {
    $place = Place::factory()->online()->create();

    expect($place->fresh())
        ->type->toBe(PlaceType::Online)
        ->address_line1->toBeNull()
        ->city->toBeNull()
        ->latitude->toBeNull();
});

test('a place has many opening hours', function (): void {
    $place = Place::factory()->create();
    OpeningHour::factory()->count(7)->for($place)->create();

    expect($place->openingHours)->toHaveCount(7);
});

test('deleting a place deletes its opening hours', function (): void {
    $place = Place::factory()->create();
    $openingHour = OpeningHour::factory()->for($place)->create();

    $place->delete();

    $this->assertDatabaseMissing('opening_hours', ['id' => $openingHour->id]);
});
