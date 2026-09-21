<?php

use App\Models\Membership;
use App\Models\Organization;
use App\Models\Place;
use App\Models\User;
use App\Models\Webpage;

test('guests are redirected to the login page', function (): void {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard lists only the businesses the user belongs to', function (): void {
    $user = User::factory()->create();
    $theirs = Organization::factory()->create(['name' => 'Red Truck Coffee']);
    Organization::factory()->create(['name' => 'Someone Elses Diner']);
    Membership::factory()->for($user)->for($theirs)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->has('businesses', 1)
            ->where('businesses.0.name', 'Red Truck Coffee'));
});

test('a business with no description or locations is not marked profile complete', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create(['description' => null]);
    Membership::factory()->for($user)->for($organization)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('businesses.0.is_profile_complete', false));
});

test('a business with a description and a location is marked profile complete', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create(['description' => 'Small-batch coffee']);
    Membership::factory()->for($user)->for($organization)->create();
    Place::factory()->for($organization)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('businesses.0.is_profile_complete', true));
});

test('a business with no page yet is not marked published', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('businesses.0.is_page_published', false));
});

test('a business with a published page is marked published', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    Webpage::factory()->home()->published()->for($organization)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('businesses.0.is_page_published', true));
});

test('a published page that is not the home page does not count as published', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    Webpage::factory()->published()->for($organization)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('businesses.0.is_page_published', false));
});
