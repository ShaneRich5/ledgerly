import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CalendarClock,
    FolderGit2,
    LayoutGrid,
    MapPin,
    Store,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { OrganizationSwitcher } from '@/components/organization-switcher';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import organizations from '@/routes/organizations';
import type { NavItem, Organization } from '@/types';

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

type SidebarPageProps = {
    organization?: Organization;
};

/**
 * The one navigation surface for the whole app. When the current page belongs
 * to a business, the switcher shows it and the main nav becomes that
 * business's sections instead of the global nav — pages never render their
 * own secondary sidebar.
 */
export function AppSidebar() {
    const { organization } = usePage<SidebarPageProps>().props;

    const businessNavItems: NavItem[] = organization
        ? [
              {
                  title: 'Details',
                  href: organizations.edit(organization.slug),
                  icon: Store,
              },
              {
                  title: 'Website Builder',
                  href: organizations.pages.index(organization.slug),
                  icon: LayoutGrid,
              },
              {
                  title: 'Locations',
                  href: organizations.places.index(organization.slug),
                  icon: MapPin,
              },
              {
                  title: 'Appearances',
                  href: organizations.appearances.index(organization.slug),
                  icon: CalendarClock,
              },
              {
                  title: 'People',
                  href: organizations.members.index(organization.slug),
                  icon: Users,
              },
          ]
        : [];

    // Always reachable, even from inside a business's own section, so
    // switching context never requires the browser back button.
    const generalNavItems: NavItem[] = organization
        ? [
              { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
              {
                  title: 'All businesses',
                  href: organizations.index(),
                  icon: Users,
              },
          ]
        : [
              { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
              { title: 'Businesses', href: organizations.index(), icon: Store },
          ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>

                <OrganizationSwitcher current={organization} />
            </SidebarHeader>

            <SidebarContent>
                {organization && (
                    <NavMain items={businessNavItems} label="Business" />
                )}
                <NavMain items={generalNavItems} label="General" />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
