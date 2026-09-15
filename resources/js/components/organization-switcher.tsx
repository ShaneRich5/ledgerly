import { Link, usePage } from '@inertiajs/react';
import { ChevronsUpDown, Plus, Store } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useIsMobile } from '@/hooks/use-mobile';
import organizations from '@/routes/organizations';
import type { Organization } from '@/types';

/**
 * Lets a signed-in user jump between their businesses from anywhere in the
 * app, and shows which one (if any) the current page belongs to. This is the
 * one place business navigation lives — pages don't render their own nav.
 */
export function OrganizationSwitcher({ current }: { current?: Organization }) {
    const { organizations: options } = usePage().props;
    const { state } = useSidebar();
    const isMobile = useIsMobile();

    if (options.length === 0) {
        return null;
    }

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton
                            size="lg"
                            className="data-[state=open]:bg-sidebar-accent"
                        >
                            <div className="bg-sidebar-primary text-sidebar-primary-foreground flex aspect-square size-8 items-center justify-center rounded-lg">
                                <Store className="size-4" />
                            </div>
                            <div className="grid flex-1 text-left text-sm leading-tight">
                                <span className="truncate font-medium">
                                    {current?.name ?? 'Your businesses'}
                                </span>
                                <span className="text-muted-foreground truncate text-xs">
                                    {current
                                        ? 'Switch business'
                                        : `${options.length} total`}
                                </span>
                            </div>
                            <ChevronsUpDown className="ml-auto size-4" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                        align="start"
                        side={
                            isMobile
                                ? 'bottom'
                                : state === 'collapsed'
                                  ? 'right'
                                  : 'bottom'
                        }
                    >
                        <DropdownMenuLabel className="text-muted-foreground text-xs">
                            Your businesses
                        </DropdownMenuLabel>

                        {options.map((option) => (
                            <DropdownMenuItem key={option.id} asChild>
                                <Link
                                    href={organizations.edit(option.slug)}
                                    className="cursor-pointer"
                                >
                                    <Store />
                                    {option.name}
                                </Link>
                            </DropdownMenuItem>
                        ))}

                        <DropdownMenuSeparator />

                        <DropdownMenuItem asChild>
                            <Link
                                href={organizations.create()}
                                className="cursor-pointer"
                            >
                                <Plus />
                                Add a business
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
