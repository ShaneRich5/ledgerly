import { Form, Head, Link } from '@inertiajs/react';
import OrganizationPlaceController from '@/actions/App/Http/Controllers/OrganizationPlaceController';
import Heading from '@/components/heading';
import PlaceForm from '@/components/place-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import organizations from '@/routes/organizations';
import type { Organization, Place, PlaceTypeOption } from '@/types';

function describe(place: Place): string {
    const parts = [place.address_line1, place.city, place.state].filter(
        Boolean,
    );

    if (parts.length > 0) {
        return parts.join(', ');
    }

    return place.notes ?? 'No address yet';
}

export default function OrganizationPlaces({
    organization,
    places,
    placeTypes,
    canEdit,
}: {
    organization: Organization;
    places: Place[];
    placeTypes: PlaceTypeOption[];
    canEdit: boolean;
}) {
    return (
        <>
            <Head title={`${organization.name} locations`} />

            <div className="space-y-8 p-4">
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Locations"
                        description="Where customers can find you. Add a popup location if you move around."
                    />

                    {places.length === 0 ? (
                        <div className="rounded-xl border border-dashed p-8 text-center">
                            <p className="text-muted-foreground text-sm">
                                No locations yet. Add your first one below.
                            </p>
                        </div>
                    ) : (
                        <ul className="space-y-3">
                            {places.map((place) => (
                                <li
                                    key={place.id}
                                    className="rounded-xl border"
                                >
                                    <details className="group">
                                        <summary className="flex cursor-pointer items-center justify-between gap-3 p-4">
                                            <div className="min-w-0">
                                                <p className="flex items-center gap-2 font-medium">
                                                    <span className="truncate">
                                                        {place.name ??
                                                            'Unnamed location'}
                                                    </span>

                                                    {place.is_primary && (
                                                        <Badge variant="secondary">
                                                            Main
                                                        </Badge>
                                                    )}
                                                </p>

                                                <p className="text-muted-foreground mt-0.5 truncate text-sm">
                                                    {describe(place)}
                                                </p>
                                            </div>

                                            <span className="text-muted-foreground shrink-0 text-sm">
                                                {canEdit ? 'Edit' : 'Details'}
                                            </span>
                                        </summary>

                                        <div className="space-y-6 border-t p-4">
                                            {canEdit ? (
                                                <>
                                                    <Button
                                                        variant="secondary"
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={organizations.places.hours.edit(
                                                                {
                                                                    organization:
                                                                        organization.slug,
                                                                    place: place.id,
                                                                },
                                                            )}
                                                        >
                                                            Manage hours
                                                        </Link>
                                                    </Button>

                                                    <PlaceForm
                                                        action={OrganizationPlaceController.update.form(
                                                            {
                                                                organization:
                                                                    organization.slug,
                                                                place: place.id,
                                                            },
                                                        )}
                                                        placeTypes={placeTypes}
                                                        place={place}
                                                        submitLabel="Save location"
                                                        idPrefix={`place-${place.id}`}
                                                    />

                                                    <Form
                                                        {...OrganizationPlaceController.destroy.form(
                                                            {
                                                                organization:
                                                                    organization.slug,
                                                                place: place.id,
                                                            },
                                                        )}
                                                        options={{
                                                            preserveScroll: true,
                                                        }}
                                                    >
                                                        {({ processing }) => (
                                                            <Button
                                                                variant="outline"
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                Remove this
                                                                location
                                                            </Button>
                                                        )}
                                                    </Form>
                                                </>
                                            ) : (
                                                <p className="text-muted-foreground text-sm">
                                                    {describe(place)}
                                                </p>
                                            )}
                                        </div>
                                    </details>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                {canEdit && (
                    <div className="space-y-6">
                        <Heading
                            variant="small"
                            title="Add a location"
                            description="Leave the address blank for online-only or roaming spots"
                        />

                        <PlaceForm
                            action={OrganizationPlaceController.store.form(
                                organization.slug,
                            )}
                            placeTypes={placeTypes}
                            submitLabel="Add location"
                            idPrefix="new-place"
                        />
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
