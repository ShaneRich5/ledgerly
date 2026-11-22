import { usePage } from '@inertiajs/react';
import type { Permission } from '@/types';

/**
 * Whether the signed-in user has a permission in the business named in the
 * URL. The server shares the full map on every page, so this is always false
 * outside a business rather than undefined.
 */
export function useCan(permission: Permission): boolean {
    return usePage().props.can[permission] ?? false;
}
