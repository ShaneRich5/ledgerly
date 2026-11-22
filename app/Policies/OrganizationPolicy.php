<?php

namespace App\Policies;

use App\Enums\Permission;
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
        return $organization->membershipFor($user) instanceof Membership;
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
        return $this->hasPermission($user, $organization, Permission::OrganizationUpdate);
    }

    /**
     * Determine whether the user can delete the organization.
     */
    public function delete(User $user, Organization $organization): bool
    {
        return $this->hasPermission($user, $organization, Permission::OrganizationDelete);
    }

    /**
     * Determine whether the user can invite and remove members.
     */
    public function manageMembers(User $user, Organization $organization): bool
    {
        return $this->hasPermission($user, $organization, Permission::MembersManage);
    }

    private function hasPermission(User $user, Organization $organization, Permission $permission): bool
    {
        return $organization->membershipFor($user)?->hasPermission($permission) ?? false;
    }
}
