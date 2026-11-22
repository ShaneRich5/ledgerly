<?php

namespace App\Policies;

use App\Enums\MembershipRole;
use App\Enums\Permission;
use App\Models\Membership;
use App\Models\User;

/**
 * Decides who can act on a particular member, on top of the organization-wide
 * members.manage permission: owners are protected from everyone but themselves.
 */
class MembershipPolicy
{
    /**
     * Determine whether the user can change this member's role.
     */
    public function update(User $user, Membership $membership): bool
    {
        if (! $this->canManageMembers($user, $membership)) {
            return false;
        }

        return $membership->role !== MembershipRole::Owner || $this->isOwnMembership($user, $membership);
    }

    /**
     * Determine whether the user can remove this member. Anyone may leave.
     */
    public function delete(User $user, Membership $membership): bool
    {
        if ($this->isOwnMembership($user, $membership)) {
            return true;
        }

        return $membership->role !== MembershipRole::Owner && $this->canManageMembers($user, $membership);
    }

    private function canManageMembers(User $user, Membership $membership): bool
    {
        return $membership->organization->membershipFor($user)?->hasPermission(Permission::MembersManage) ?? false;
    }

    private function isOwnMembership(User $user, Membership $membership): bool
    {
        return $membership->user_id === $user->id;
    }
}
