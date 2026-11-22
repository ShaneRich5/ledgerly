<?php

use App\Enums\MembershipRole;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Arr;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\AssertableInertia as Assert;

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
    $ownerMembership = Membership::factory()->owner()->for($organization)->create();
    Membership::factory()->for($editor)->for($organization)->create();

    $this->actingAs($editor)
        ->post(route('organizations.members.store', $organization), [
            'email' => $outsider->email,
            'role' => MembershipRole::Editor->value,
        ])
        ->assertForbidden();

    $this->actingAs($editor)
        ->delete(route('organizations.members.destroy', [$organization, $ownerMembership]))
        ->assertForbidden();

    expect($organization->memberships()->count())->toBe(2);
});

test('an admin cannot add someone as an owner', function (): void {
    $admin = User::factory()->create();
    $newMember = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->admin()->for($admin)->for($organization)->create();

    $response = $this->actingAs($admin)->post(route('organizations.members.store', $organization), [
        'email' => $newMember->email,
        'role' => MembershipRole::Owner->value,
    ]);

    $response->assertSessionHasErrors(['role' => "You can't give someone that role."]);
    $this->assertDatabaseMissing('memberships', ['user_id' => $newMember->id]);
});

test('an admin cannot promote a member to owner', function (): void {
    $admin = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->admin()->for($admin)->for($organization)->create();
    $editorMembership = Membership::factory()->for($organization)->create();

    $response = $this->actingAs($admin)
        ->patch(route('organizations.members.update', [$organization, $editorMembership]), [
            'role' => MembershipRole::Owner->value,
        ]);

    $response->assertSessionHasErrors(['role' => "You can't give someone that role."]);
    expect($editorMembership->fresh()->role)->toBe(MembershipRole::Editor);
});

test('an admin can add an editor', function (): void {
    $admin = User::factory()->create();
    $newMember = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->admin()->for($admin)->for($organization)->create();

    $response = $this->actingAs($admin)->post(route('organizations.members.store', $organization), [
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

test('an owner cannot remove or demote a co-owner', function (): void {
    $owner = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($owner)->for($organization)->create();
    $coOwnerMembership = Membership::factory()->owner()->for($organization)->create();

    $this->actingAs($owner)
        ->patch(route('organizations.members.update', [$organization, $coOwnerMembership]), [
            'role' => MembershipRole::Editor->value,
        ])
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('organizations.members.destroy', [$organization, $coOwnerMembership]))
        ->assertForbidden();

    expect($coOwnerMembership->fresh()->role)->toBe(MembershipRole::Owner);
});

test('a member can leave the organization', function (): void {
    $editor = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($organization)->create();
    $editorMembership = Membership::factory()->for($editor)->for($organization)->create();

    $response = $this->actingAs($editor)
        ->delete(route('organizations.members.destroy', [$organization, $editorMembership]));

    $response->assertRedirect(route('organizations.index'));
    $this->assertModelMissing($editorMembership);
});

test('the people page tells an admin which roles they can give and who they can act on', function (): void {
    $admin = User::factory()->create();
    $organization = Organization::factory()->create();
    $adminMembership = Membership::factory()->admin()->for($admin)->for($organization)->create();
    $ownerMembership = Membership::factory()->owner()->for($organization)->create();
    $editorMembership = Membership::factory()->for($organization)->create();

    $this->actingAs($admin)
        ->get(route('organizations.members.index', $organization))
        ->assertInertia(fn (Assert $page): AssertableInertia => $page
            ->component('organizations/members')
            ->where('assignableRoles', [MembershipRole::Admin->value, MembershipRole::Editor->value])
            ->where('members', fn ($members): bool => collect($members)->keyBy('id')->map(fn (array $member): array => Arr::only($member, ['can_update', 'can_remove', 'is_current_user']))->all() == [
                $adminMembership->id => ['can_update' => true, 'can_remove' => true, 'is_current_user' => true],
                $ownerMembership->id => ['can_update' => false, 'can_remove' => false, 'is_current_user' => false],
                $editorMembership->id => ['can_update' => true, 'can_remove' => true, 'is_current_user' => false],
            ])
        );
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

test('the people page tells the only owner they cannot leave yet', function (): void {
    $owner = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($owner)->for($organization)->create();
    Membership::factory()->admin()->for($organization)->create();

    $this->actingAs($owner)
        ->get(route('organizations.members.index', $organization))
        ->assertInertia(fn (Assert $page): Assert => $page->where('isSoleOwner', true));
});

test('the people page lets a co-owner know they can leave', function (): void {
    $owner = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($owner)->for($organization)->create();
    Membership::factory()->owner()->for($organization)->create();

    $this->actingAs($owner)
        ->get(route('organizations.members.index', $organization))
        ->assertInertia(fn (Assert $page): Assert => $page->where('isSoleOwner', false));
});
