import { Head, Link } from '@inertiajs/react';
import { MapPin, Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import organizations from '@/routes/organizations';
import type { OrganizationSummary } from '@/types';

export default function OrganizationsIndex({
    organizations: businesses,
}: {
    organizations: OrganizationSummary[];
}) {
    return (
        <>
            <Head title="Your businesses" />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Your businesses"
                        description="Each business has its own details, locations, and public page"
                    />

                    <Button asChild>
                        <Link href={organizations.create()}>
                            <Plus className="h-4 w-4" />
                            Add a business
                        </Link>
                    </Button>
                </div>

                {businesses.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-8 text-center">
                        <h3 className="text-base font-medium">
                            You haven't added a business yet
                        </h3>
                        <p className="text-muted-foreground mx-auto mt-1 max-w-sm text-sm">
                            Add your business to start building the page your
                            customers will see.
                        </p>
                        <Button asChild className="mt-4">
                            <Link href={organizations.create()}>
                                Add a business
                            </Link>
                        </Button>
                    </div>
                ) : (
                    <ul className="space-y-3">
                        {businesses.map((business) => (
                            <li key={business.id}>
                                <Link
                                    href={organizations.edit(business.slug)}
                                    className="hover:bg-muted/50 flex items-center justify-between gap-4 rounded-xl border p-4 transition-colors"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">
                                            {business.name}
                                        </p>
                                        <p className="text-muted-foreground mt-0.5 flex items-center gap-1 text-sm">
                                            <MapPin className="h-3.5 w-3.5" />
                                            {business.places_count === 1
                                                ? '1 location'
                                                : `${business.places_count} locations`}
                                        </p>
                                    </div>

                                    {business.role === 'owner' && (
                                        <Badge variant="secondary">Owner</Badge>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

OrganizationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Businesses',
            href: organizations.index(),
        },
    ],
};
