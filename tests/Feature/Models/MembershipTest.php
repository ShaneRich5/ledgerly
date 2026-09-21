<?php

use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\QueryException;

test('an organization lists the users who belong to it', function (): void {
    $organization = Organization::factory()->create();
    $user = User::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    expect($organization->members->pluck('id')->all())->toBe([$user->id]);
});

test('a user lists the organizations they belong to', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    expect($user->organizations->pluck('id')->all())->toBe([$organization->id]);
});

test('a user cannot be added to the same organization twice', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    expect(fn () => Membership::factory()->for($user)->for($organization)->create())
        ->toThrow(QueryException::class);
});

test('deleting an organization removes its memberships', function (): void {
    $organization = Organization::factory()->create();
    $membership = Membership::factory()->for($organization)->create();

    $organization->delete();

    $this->assertDatabaseMissing('memberships', ['id' => $membership->id]);
});

test('deleting a user removes their memberships', function (): void {
    $user = User::factory()->create();
    $membership = Membership::factory()->for($user)->create();

    $user->delete();

    $this->assertDatabaseMissing('memberships', ['id' => $membership->id]);
});
