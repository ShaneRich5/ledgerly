<?php

use App\Enums\MembershipRole;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;

test('a member can view and update their organization', function (MembershipRole $role): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create(['role' => $role]);

    expect($user->can('view', $organization))->toBeTrue()
        ->and($user->can('update', $organization))->toBeTrue();
})->with(MembershipRole::cases());

test('someone who is not a member cannot view or update the organization', function (): void {
    $outsider = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($organization)->create();

    expect($outsider->can('view', $organization))->toBeFalse()
        ->and($outsider->can('update', $organization))->toBeFalse();
});

test('only an owner can delete the organization', function (): void {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $editor = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($owner)->for($organization)->create();
    Membership::factory()->admin()->for($admin)->for($organization)->create();
    Membership::factory()->for($editor)->for($organization)->create();

    expect($owner->can('delete', $organization))->toBeTrue()
        ->and($admin->can('delete', $organization))->toBeFalse()
        ->and($editor->can('delete', $organization))->toBeFalse();
});

test('owners and admins can manage members but editors cannot', function (): void {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $editor = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($owner)->for($organization)->create();
    Membership::factory()->admin()->for($admin)->for($organization)->create();
    Membership::factory()->for($editor)->for($organization)->create();

    expect($owner->can('manageMembers', $organization))->toBeTrue()
        ->and($admin->can('manageMembers', $organization))->toBeTrue()
        ->and($editor->can('manageMembers', $organization))->toBeFalse();
});
