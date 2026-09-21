<?php

use App\Enums\MembershipRole;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;

test('an owner can add an existing user to the organization', function (): void {
    $owner = User::factory()->create();
    $newMember = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($owner)->for($organization)->create();

    $response = $this->actingAs($owner)->post(route('organizations.members.store', $organization), [
        'email' => $newMember->email,
        'role' => MembershipRole::Editor->value,
    ]);

    $response->assertRedirect(route('organizations.members.index', $organization));

    $this->assertDatabaseHas('memberships', [
        'user_id' => $newMember->id,
        'organization_id' => $organization->id,
        'role' => MembershipRole::Editor->value,
    ]);
});

test('adding an email with no account is rejected', function (): void {
    $owner = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($owner)->for($organization)->create();

    $response = $this->actingAs($owner)->post(route('organizations.members.store', $organization), [
        'email' => 'nobody@example.com',
        'role' => MembershipRole::Editor->value,
    ]);

    $response->assertSessionHasErrors('email');
    expect($organization->memberships()->count())->toBe(1);
});

test('adding someone who is already a member is rejected', function (): void {
    $owner = User::factory()->create();
    $existing = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($owner)->for($organization)->create();
    Membership::factory()->for($existing)->for($organization)->create();

    $response = $this->actingAs($owner)->post(route('organizations.members.store', $organization), [
        'email' => $existing->email,
        'role' => MembershipRole::Editor->value,
    ]);

    $response->assertSessionHasErrors('email');
    expect($organization->memberships()->count())->toBe(2);
});

test('an editor cannot add or remove members', function (): void {
    $editor = User::factory()->create();
    $outsider = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($organization)->create();
    $editorMembership = Membership::factory()->for($editor)->for($organization)->create();

    $this->actingAs($editor)
        ->post(route('organizations.members.store', $organization), [
            'email' => $outsider->email,
            'role' => MembershipRole::Editor->value,
        ])
        ->assertForbidden();

    $this->actingAs($editor)
        ->delete(route('organizations.members.destroy', [$organization, $editorMembership]))
        ->assertForbidden();

    expect($organization->memberships()->count())->toBe(2);
});

test('the last owner cannot be removed', function (): void {
    $owner = User::factory()->create();
    $organization = Organization::factory()->create();
    $ownerMembership = Membership::factory()->owner()->for($owner)->for($organization)->create();
    Membership::factory()->for($organization)->create();

    $response = $this->actingAs($owner)
        ->from(route('organizations.members.index', $organization))
        ->delete(route('organizations.members.destroy', [$organization, $ownerMembership]));

    $response->assertSessionHasErrors('membership');
    $this->assertModelExists($ownerMembership);
});

test('the last owner cannot be demoted to editor', function (): void {
    $owner = User::factory()->create();
    $organization = Organization::factory()->create();
    $ownerMembership = Membership::factory()->owner()->for($owner)->for($organization)->create();

    $response = $this->actingAs($owner)
        ->from(route('organizations.members.index', $organization))
        ->patch(route('organizations.members.update', [$organization, $ownerMembership]), [
            'role' => MembershipRole::Editor->value,
        ]);

    $response->assertSessionHasErrors('role');
    expect($ownerMembership->fresh()->role)->toBe(MembershipRole::Owner);
});

test('an owner can be demoted when another owner remains', function (): void {
    $owner = User::factory()->create();
    $organization = Organization::factory()->create();
    $ownerMembership = Membership::factory()->owner()->for($owner)->for($organization)->create();
    Membership::factory()->owner()->for($organization)->create();

    $response = $this->actingAs($owner)
        ->patch(route('organizations.members.update', [$organization, $ownerMembership]), [
            'role' => MembershipRole::Editor->value,
        ]);

    $response->assertRedirect(route('organizations.members.index', $organization));
    expect($ownerMembership->fresh()->role)->toBe(MembershipRole::Editor);
});

test('a membership from another organization cannot be reached through this one', function (): void {
    $owner = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($owner)->for($organization)->create();

    $otherOrganization = Organization::factory()->create();
    $otherMembership = Membership::factory()->for($otherOrganization)->create();

    $this->actingAs($owner)
        ->delete(route('organizations.members.destroy', [$organization, $otherMembership]))
        ->assertNotFound();

    $this->assertModelExists($otherMembership);
});
