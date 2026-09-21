<?php

use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;

test('the businesses list is shared with every page for the sidebar switcher', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create(['name' => 'Red Truck Coffee']);
    Membership::factory()->for($user)->for($organization)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->has('organizations', 1)
            ->where('organizations.0.name', 'Red Truck Coffee'));
});

test('a guest is shared an empty businesses list rather than an error', function (): void {
    $this->get(route('home'))
        ->assertInertia(fn ($page) => $page->where('organizations', []));
});

test('the businesses list only includes organizations the user belongs to', function (): void {
    $user = User::factory()->create();
    $theirs = Organization::factory()->create();
    Organization::factory()->create();
    Membership::factory()->for($user)->for($theirs)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->has('organizations', 1));
});
