<?php

use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('an owner can save business contacts and see them on the details form', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($user)->for($organization)->create();

    $this->actingAs($user)->patch(route('organizations.update', $organization), [
        'name' => $organization->name,
        'slug' => $organization->slug,
        'phone' => '+1 202-555-0100',
        'email' => 'inquiries@example.com',
    ])->assertRedirect(route('organizations.edit', $organization));

    $this->assertDatabaseHas('organizations', [
        'id' => $organization->id,
        'phone' => '+1 202-555-0100',
        'email' => 'inquiries@example.com',
    ]);

    $this->get(route('organizations.edit', $organization))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('organizations/edit')
            ->where('organization.phone', '+1 202-555-0100')
            ->where('organization.email', 'inquiries@example.com'));
});

test('an owner can clear saved business contacts', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create([
        'phone' => '+1 202-555-0100',
        'email' => 'inquiries@example.com',
    ]);
    Membership::factory()->owner()->for($user)->for($organization)->create();

    $this->actingAs($user)->patch(route('organizations.update', $organization), [
        'name' => $organization->name,
        'slug' => $organization->slug,
        'phone' => '',
        'email' => '',
    ])->assertRedirect(route('organizations.edit', $organization));

    $this->assertDatabaseHas('organizations', [
        'id' => $organization->id,
        'phone' => null,
        'email' => null,
    ]);
});

test('invalid business contact input does not alter saved contacts', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create([
        'phone' => '+1 202-555-0100',
        'email' => 'inquiries@example.com',
    ]);
    Membership::factory()->owner()->for($user)->for($organization)->create();

    $this->actingAs($user)->patch(route('organizations.update', $organization), [
        'name' => $organization->name,
        'slug' => $organization->slug,
        'phone' => str_repeat('1', 51),
        'email' => 'not-an-email',
    ])->assertSessionHasErrors(['phone', 'email']);

    $this->assertDatabaseHas('organizations', [
        'id' => $organization->id,
        'phone' => '+1 202-555-0100',
        'email' => 'inquiries@example.com',
    ]);
});
