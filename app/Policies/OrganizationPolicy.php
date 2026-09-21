<?php

namespace App\Policies;

use App\Enums\MembershipRole;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    /**
     * Determine whether the user can view the organization.
     */
    public function view(User $user, Organization $organization): bool
    {
        return $this->membership($user, $organization) instanceof Membership;
    }

    /**
     * Determine whether the user can create an organization.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the organization.
     */
    public function update(User $user, Organization $organization): bool
    {
        return $this->membership($user, $organization) instanceof Membership;
    }

    /**
     * Determine whether the user can delete the organization.
     */
    public function delete(User $user, Organization $organization): bool
    {
        return $this->membership($user, $organization)?->role === MembershipRole::Owner;
    }

    /**
     * Determine whether the user can invite and remove members.
     */
    public function manageMembers(User $user, Organization $organization): bool
    {
        return $this->membership($user, $organization)?->role === MembershipRole::Owner;
    }

    private function membership(User $user, Organization $organization): ?Membership
    {
        return $organization->memberships->firstWhere('user_id', $user->id);
    }
}
