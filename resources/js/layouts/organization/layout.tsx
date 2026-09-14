import { Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import organizations from '@/routes/organizations';
import type { NavItem, Organization } from '@/types';

type OrganizationPageProps = {
    organization?: Organization;
};

export default function OrganizationLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { organization } = usePage<OrganizationPageProps>().props;

    if (!organization) {
        return <div className="px-4 py-6">{children}</div>;
    }

    const navItems: NavItem[] = [
        {
            title: 'Details',
            href: organizations.edit(organization.slug),
            icon: null,
        },
        {
            title: 'Your page',
            href: organizations.page.edit(organization.slug),
            icon: null,
        },
        {
            title: 'Locations',
            href: organizations.places.index(organization.slug),
            icon: null,
        },
        {
            title: 'People',
            href: organizations.members.index(organization.slug),
            icon: null,
        },
    ];

    return (
        <div className="px-4 py-6">
            <Heading
                title={organization.name}
                description="Manage your business details, locations, and the people who help run it"
            />

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-48">
                    <nav
                        className="flex flex-col space-y-1 space-x-0"
                        aria-label="Business"
                    >
                        {navItems.map((item, index) => (
                            <Button
                                key={`${toUrl(item.href)}-${index}`}
                                size="sm"
                                variant="ghost"
                                asChild
                                className={cn('w-full justify-start', {
                                    'bg-muted': isCurrentOrParentUrl(item.href),
                                })}
                            >
                                <Link href={item.href}>{item.title}</Link>
                            </Button>
                        ))}
                    </nav>

                    <Separator className="my-4" />

                    <Button
                        size="sm"
                        variant="ghost"
                        asChild
                        className="w-full justify-start"
                    >
                        <Link href={organizations.create()}>
                            <Plus className="h-4 w-4" />
                            Add a business
                        </Link>
                    </Button>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-12">
                        {children}
                    </section>
                </div>
            </div>
        </div>
    );
}
