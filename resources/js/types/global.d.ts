import type { Auth } from '@/types/auth';
import type { OrganizationOption, Permission } from '@/types/organization';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            organizations: OrganizationOption[];
            sidebarOpen: boolean;
            /** What the user may do in the business named in the URL; all false elsewhere. */
            can: Record<Permission, boolean>;
            [key: string]: unknown;
        };
    }
}
