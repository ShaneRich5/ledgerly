import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Circle, ExternalLink, Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import organizations from '@/routes/organizations';
import type { DashboardBusiness } from '@/types';

function StatusRow({ done, label }: { done: boolean; label: string }) {
    return (
        <div className="flex items-center gap-2 text-sm">
            {done ? (
                <CheckCircle2 className="text-primary h-4 w-4 shrink-0" />
            ) : (
                <Circle className="text-muted-foreground h-4 w-4 shrink-0" />
            )}
            <span className={done ? undefined : 'text-muted-foreground'}>
                {label}
            </span>
        </div>
    );
}

function BusinessCard({ business }: { business: DashboardBusiness }) {
    const nextStep = !business.is_profile_complete
        ? {
              label: 'Add your details',
              href: organizations.edit(business.slug),
          }
        : !business.is_page_published
          ? {
                label: 'Build your page',
                href: organizations.pages.index(business.slug),
            }
          : null;

    return (
        <div className="space-y-4 rounded-xl border p-4">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="truncate font-medium">{business.name}</p>
                    {business.role === 'owner' && (
                        <Badge variant="secondary" className="mt-1">
                            Owner
                        </Badge>
                    )}
                </div>
            </div>

            <div className="space-y-1.5">
                <StatusRow
                    done={business.is_profile_complete}
                    label="Business details added"
                />
                <StatusRow
                    done={business.is_page_published}
                    label="Page published"
                />
            </div>

            <div className="flex items-center gap-2">
                {nextStep ? (
                    <Button size="sm" asChild>
                        <Link href={nextStep.href}>{nextStep.label}</Link>
                    </Button>
                ) : (
                    <Button size="sm" variant="secondary" asChild>
                        <Link href={organizations.pages.index(business.slug)}>
                            <ExternalLink className="h-4 w-4" />
                            View your pages
                        </Link>
                    </Button>
                )}

                <Button size="sm" variant="ghost" asChild>
                    <Link href={organizations.edit(business.slug)}>Manage</Link>
                </Button>
            </div>
        </div>
    );
}

export default function Dashboard({
    businesses,
}: {
    businesses: DashboardBusiness[];
}) {
    return (
        <>
            <Head title="Dashboard" />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Dashboard"
                        description="Your businesses and what's left to do for each"
                    />

                    {businesses.length > 0 && (
                        <Button asChild>
                            <Link href={organizations.create()}>
                                <Plus className="h-4 w-4" />
                                Add a business
                            </Link>
                        </Button>
                    )}
                </div>

                {businesses.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-8 text-center">
                        <h3 className="text-base font-medium">
                            Let's get your business online
                        </h3>
                        <p className="text-muted-foreground mx-auto mt-1 max-w-sm text-sm">
                            Add your business, fill in a few details, and
                            publish a page customers can find.
                        </p>
                        <Button asChild className="mt-4">
                            <Link href={organizations.create()}>
                                Add your business
                            </Link>
                        </Button>
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {businesses.map((business) => (
                            <BusinessCard
                                key={business.id}
                                business={business}
                            />
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
