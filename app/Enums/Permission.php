<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Something a member may do within a business. Roles grant these, and
 * policies check them, so no policy ever compares role names directly.
 */
enum Permission: string
{
    /** Edit details, places, hours, appearances and pages, and publish them. */
    case OrganizationUpdate = 'organization.update';

    case OrganizationDelete = 'organization.delete';

    /** Add, remove and change the roles of admins and editors. */
    case MembersManage = 'members.manage';

    /** Hand out the owner role. Owners can never demote or remove each other. */
    case OwnersManage = 'owners.manage';
}
