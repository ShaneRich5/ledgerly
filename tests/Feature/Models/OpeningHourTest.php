<?php

use App\Models\OpeningHour;

test('a closed day records no opening or closing time', function (): void {
    $openingHour = OpeningHour::factory()->closed()->create();

    expect($openingHour->fresh())
        ->is_closed->toBeTrue()
        ->opens_at->toBeNull()
        ->closes_at->toBeNull();
});

test('a trading day records its hours and stays open', function (): void {
    $openingHour = OpeningHour::factory()->create([
        'day_of_week' => 6,
        'opens_at' => '08:30:00',
        'closes_at' => '12:00:00',
    ]);

    expect($openingHour->fresh())
        ->is_closed->toBeFalse()
        ->day_of_week->toBe(6)
        ->opens_at->toBe('08:30:00')
        ->closes_at->toBe('12:00:00');
});

test('a note explains hours that vary', function (): void {
    $openingHour = OpeningHour::factory()->create([
        'note' => 'Closes early on public holidays.',
    ]);

    expect($openingHour->fresh()->note)->toBe('Closes early on public holidays.');
});
