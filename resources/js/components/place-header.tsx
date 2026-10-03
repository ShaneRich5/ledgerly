import { Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { describePlace } from '@/lib/places';
import { cn } from '@/lib/utils';
import organizations from '@/routes/organizations';
import type { NavItem, Organization, Place } from '@/types';

/**
 * The title and section tabs shared by every page about one location, so
 * details and hours read as one place rather than two separate screens.
 */
export default function PlaceHeader({
    organization,
    place,
}: {
    organization: Organization;
    place: Place;
}) {
    const { isCurrentUrl } = useCurrentUrl();
    const params = { organization: organization.slug, place: place.id };

    const tabs: NavItem[] = [
        { title: 'Details', href: organizations.places.edit(params) },
        { title: 'Hours', href: organizations.places.hours.edit(params) },
    ];

    return (
        <div className="space-y-4">
            <Link
                href={organizations.places.index(organization.slug)}
                className="text-muted-foreground hover:text-foreground inline-flex items-center gap-1 text-sm"
            >
                <ChevronLeft className="size-4" />
                All locations
            </Link>

            <div>
                <div className="flex flex-wrap items-center gap-2">
                    <h1 className="text-xl font-semibold tracking-tight">
                        {place.name ?? 'Unnamed location'}
                    </h1>

                    {place.is_primary && (
                        <Badge variant="secondary">Main</Badge>
                    )}

                    <Badge variant="outline" className="capitalize">
                        {place.type}
                    </Badge>
                </div>

                <p className="text-muted-foreground mt-1 text-sm">
                    {describePlace(place)}
                </p>
            </div>

            <nav aria-label="Location sections" className="flex gap-6 border-b">
                {tabs.map((tab) => {
                    const isActive = isCurrentUrl(tab.href);

                    return (
                        <Link
                            key={tab.title}
                            href={tab.href}
                            prefetch
                            aria-current={isActive ? 'page' : undefined}
                            className={cn(
                                '-mb-px border-b-2 pb-2.5 text-sm font-medium transition-colors',
                                isActive
                                    ? 'border-foreground text-foreground'
                                    : 'text-muted-foreground hover:text-foreground border-transparent',
                            )}
                        >
                            {tab.title}
                        </Link>
                    );
                })}
            </nav>
        </div>
    );
}
