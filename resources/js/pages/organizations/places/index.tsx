import { Head, Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { ChevronRight, Globe, Plus, Store, Tent } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import {
    describePlace,
    isOpenOn,
    mondayFirst,
    shortDayNames,
    summarizeWeek,
} from '@/lib/places';
import { cn } from '@/lib/utils';
import organizations from '@/routes/organizations';
import type { Organization, PlaceType, PlaceWithHours } from '@/types';

const placeTypeIcons: Record<PlaceType, LucideIcon> = {
    physical: Store,
    online: Globe,
    popup: Tent,
};

function PlaceCard({
    organization,
    place,
}: {
    organization: Organization;
    place: PlaceWithHours;
}) {
    const Icon = placeTypeIcons[place.type];
    const summary = summarizeWeek(place.opening_hours);
    const params = { organization: organization.slug, place: place.id };

    // A location with no hours yet opens straight onto the hours tab, since
    // that's the only thing missing.
    const href =
        summary.length === 0
            ? organizations.places.hours.edit(params)
            : organizations.places.edit(params);

    return (
        <Link
            href={href}
            prefetch
            className="hover:border-foreground/25 flex flex-col gap-4 rounded-xl border p-4 transition-colors"
        >
            <div className="flex items-start gap-3">
                <span className="bg-muted flex size-9 shrink-0 items-center justify-center rounded-lg">
                    <Icon className="size-4" />
                </span>

                <div className="min-w-0">
                    <p className="flex flex-wrap items-center gap-2 font-medium">
                        <span className="truncate">
                            {place.name ?? 'Unnamed location'}
                        </span>

                        {place.is_primary && (
                            <Badge variant="secondary">Main</Badge>
                        )}
                    </p>

                    <p className="text-muted-foreground mt-0.5 truncate text-sm">
                        {describePlace(place)}
                    </p>
                </div>
            </div>

            <div className="grid grid-cols-7 gap-1" aria-hidden="true">
                {mondayFirst.map((dayOfWeek) => (
                    <div
                        key={dayOfWeek}
                        className="flex flex-col items-center gap-1"
                    >
                        <span className="text-muted-foreground text-[11px]">
                            {shortDayNames[dayOfWeek].charAt(0)}
                        </span>
                        <span
                            className={cn(
                                'h-1.5 w-full rounded-full',
                                isOpenOn(place.opening_hours, dayOfWeek)
                                    ? 'bg-foreground'
                                    : 'bg-muted',
                            )}
                        />
                    </div>
                ))}
            </div>

            {summary.length === 0 ? (
                <p className="text-muted-foreground text-sm">
                    No hours yet, so customers can't see when you're open.
                </p>
            ) : (
                <dl className="space-y-0.5 text-sm">
                    {summary.map((line) => (
                        <div key={line.days} className="flex gap-3">
                            <dt className="text-muted-foreground w-16 shrink-0">
                                {line.days}
                            </dt>
                            <dd>{line.hours}</dd>
                        </div>
                    ))}
                </dl>
            )}

            <span className="mt-auto flex items-center justify-end gap-0.5 border-t pt-3 text-sm font-medium">
                {summary.length === 0 ? 'Set hours' : 'Manage'}
                <ChevronRight className="size-4" />
            </span>
        </Link>
    );
}

export default function OrganizationPlaces({
    organization,
    places,
}: {
    organization: Organization;
    places: PlaceWithHours[];
}) {
    const canEdit = useCan('organization.update');

    return (
        <>
            <Head title={`${organization.name} locations`} />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <Heading
                        variant="small"
                        title="Locations"
                        description="Where customers can find you, and when. Open a location to edit its details and hours."
                    />

                    {canEdit && places.length > 0 && (
                        <Button asChild>
                            <Link
                                href={organizations.places.create(
                                    organization.slug,
                                )}
                            >
                                <Plus />
                                Add location
                            </Link>
                        </Button>
                    )}
                </div>

                {places.length === 0 ? (
                    <div className="space-y-4 rounded-xl border border-dashed p-8 text-center">
                        <p className="text-muted-foreground text-sm">
                            No locations yet. Add a storefront, a popup spot, or
                            your online shop.
                        </p>

                        {canEdit && (
                            <Button asChild>
                                <Link
                                    href={organizations.places.create(
                                        organization.slug,
                                    )}
                                >
                                    <Plus />
                                    Add your first location
                                </Link>
                            </Button>
                        )}
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                        {places.map((place) => (
                            <PlaceCard
                                key={place.id}
                                organization={organization}
                                place={place}
                            />
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

OrganizationPlaces.layout = (props: { organization: Organization }) => ({
    breadcrumbs: [
        { title: 'Businesses', href: organizations.index() },
        {
            title: props.organization.name,
            href: organizations.edit(props.organization.slug),
        },
        {
            title: 'Locations',
            href: organizations.places.index(props.organization.slug),
        },
    ],
});
