<?php

use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Models\Webpage;
use Inertia\Testing\AssertableInertia as Assert;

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

test('the permission map reflects the user role in the business named in the url', function (): void {
    $editor = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($editor)->for($organization)->create();

    $this->actingAs($editor)
        ->get(route('organizations.edit', $organization))
        ->assertInertia(fn (Assert $page): Assert => $page->where('can', [
            'organization.update' => true,
            'organization.delete' => false,
            'members.manage' => false,
            'owners.manage' => false,
        ]));
});

test('the permission map is all false away from a business', function (): void {
    $owner = User::factory()->create();
    Membership::factory()->owner()->for($owner)->create();

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('can', [
            'organization.update' => false,
            'organization.delete' => false,
            'members.manage' => false,
            'owners.manage' => false,
        ]));
});

test('the permission map grants nothing on another business public page', function (): void {
    $owner = User::factory()->create();
    Membership::factory()->owner()->for($owner)->create();
    $otherOrganization = Organization::factory()->create();
    Webpage::factory()->home()->published()->for($otherOrganization)->create();

    $this->actingAs($owner)
        ->get(route('public-page.show', $otherOrganization))
        ->assertInertia(fn (Assert $page): Assert => $page->where('can', [
            'organization.update' => false,
            'organization.delete' => false,
            'members.manage' => false,
            'owners.manage' => false,
        ]));
});
