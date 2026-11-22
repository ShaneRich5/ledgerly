<?php

declare(strict_types=1);

namespace App\Enums;

enum MembershipRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Editor = 'editor';

    public function label(): string
    {
        return match ($this) {
            self::Owner => __('Owner'),
            self::Admin => __('Admin'),
            self::Editor => __('Editor'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Owner => __('Full control, including deleting the business.'),
            self::Admin => __('Can edit everything and manage people, but not owners.'),
            self::Editor => __('Can edit details, locations, hours and pages.'),
        };
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => Permission::cases(),
            self::Admin => [Permission::OrganizationUpdate, Permission::MembersManage],
            self::Editor => [Permission::OrganizationUpdate],
        };
    }

    public function hasPermission(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /**
     * The roles someone with this role may give to other people.
     *
     * @return list<MembershipRole>
     */
    public function assignableRoles(): array
    {
        if ($this->hasPermission(Permission::OwnersManage)) {
            return self::cases();
        }

        if ($this->hasPermission(Permission::MembersManage)) {
            return array_values(array_filter(
                self::cases(),
                fn (MembershipRole $role): bool => ! $role->hasPermission(Permission::OwnersManage),
            ));
        }

        return [];
    }
}
