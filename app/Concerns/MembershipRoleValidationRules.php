<?php

namespace App\Concerns;

use App\Enums\MembershipRole;
use App\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;

/**
 * @mixin FormRequest
 */
trait MembershipRoleValidationRules
{
    /**
     * A role the current user is allowed to hand out in the routed organization,
     * so an admin can never make someone an owner.
     *
     * @return array<int, Enum|In|string>
     */
    protected function assignableRoleRules(): array
    {
        /** @var Organization $organization */
        $organization = $this->route('organization');

        $assignableRoles = $organization->membershipFor($this->user())?->role->assignableRoles() ?? [];

        // Rule::in rather than Rule::enum()->only(), because only() treats an empty list as "allow all".
        return [
            'required',
            Rule::enum(MembershipRole::class),
            Rule::in(array_map(fn (MembershipRole $role): string => $role->value, $assignableRoles)),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function assignableRoleMessages(): array
    {
        return [
            'role.in' => __("You can't give someone that role."),
        ];
    }
}
