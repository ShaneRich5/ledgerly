<?php

use App\Enums\MembershipRole;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;

test('a member with people access can change and remove admins and editors', function (MembershipRole $actorRole, MembershipRole $targetRole): void {
    $actor = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($actor)->for($organization)->create(['role' => $actorRole]);
    $target = Membership::factory()->for($organization)->create(['role' => $targetRole]);

    expect($actor->can('update', $target))->toBeTrue();
    expect($actor->can('delete', $target))->toBeTrue();
})->with([
    'owner on an admin' => [MembershipRole::Owner, MembershipRole::Admin],
    'owner on an editor' => [MembershipRole::Owner, MembershipRole::Editor],
    'admin on another admin' => [MembershipRole::Admin, MembershipRole::Admin],
    'admin on an editor' => [MembershipRole::Admin, MembershipRole::Editor],
]);

test('nobody can change or remove another owner', function (MembershipRole $actorRole): void {
    $actor = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($actor)->for($organization)->create(['role' => $actorRole]);
    $otherOwner = Membership::factory()->owner()->for($organization)->create();

    expect($actor->can('update', $otherOwner))->toBeFalse();
    expect($actor->can('delete', $otherOwner))->toBeFalse();
})->with([
    'a co-owner' => MembershipRole::Owner,
    'an admin' => MembershipRole::Admin,
    'an editor' => MembershipRole::Editor,
]);

test('an editor cannot change or remove other members', function (): void {
    $editor = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($editor)->for($organization)->create();
    $otherEditor = Membership::factory()->for($organization)->create();

    expect($editor->can('update', $otherEditor))->toBeFalse();
    expect($editor->can('delete', $otherEditor))->toBeFalse();
});

test('an owner can change their own role', function (): void {
    $owner = User::factory()->create();
    $organization = Organization::factory()->create();
    $ownMembership = Membership::factory()->owner()->for($owner)->for($organization)->create();

    expect($owner->can('update', $ownMembership))->toBeTrue();
});

test('an editor cannot change their own role', function (): void {
    $editor = User::factory()->create();
    $organization = Organization::factory()->create();
    $ownMembership = Membership::factory()->for($editor)->for($organization)->create();

    expect($editor->can('update', $ownMembership))->toBeFalse();
});

test('any member can remove themselves', function (MembershipRole $role): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    $ownMembership = Membership::factory()->for($user)->for($organization)->create(['role' => $role]);

    expect($user->can('delete', $ownMembership))->toBeTrue();
})->with(MembershipRole::cases());

test('someone outside the organization cannot change or remove its members', function (): void {
    $outsider = User::factory()->create();
    Membership::factory()->owner()->for($outsider)->create();
    $member = Membership::factory()->create();

    expect($outsider->can('update', $member))->toBeFalse();
    expect($outsider->can('delete', $member))->toBeFalse();
});
