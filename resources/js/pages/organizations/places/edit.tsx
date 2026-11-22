import { Form, Head } from '@inertiajs/react';
import OrganizationPlaceController from '@/actions/App/Http/Controllers/OrganizationPlaceController';
import Heading from '@/components/heading';
import PlaceForm from '@/components/place-form';
import PlaceHeader from '@/components/place-header';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import organizations from '@/routes/organizations';
import type { Organization, Place, PlaceTypeOption } from '@/types';

function PlaceDetailsList({ place }: { place: Place }) {
    const details = [
        {
            label: 'Address',
            value: [
                place.address_line1,
                place.address_line2,
                place.city,
                place.state,
                place.postal_code,
                place.country,
            ]
                .filter(Boolean)
                .join(', '),
        },
        { label: 'Time zone', value: place.timezone },
        { label: 'How to find you', value: place.notes },
    ].filter((detail) => detail.value);

    return (
        <dl className="max-w-xl divide-y rounded-xl border">
            {details.map((detail) => (
                <div
                    key={detail.label}
                    className="grid gap-1 p-4 sm:grid-cols-3"
                >
                    <dt className="text-muted-foreground text-sm">
                        {detail.label}
                    </dt>
                    <dd className="text-sm sm:col-span-2">{detail.value}</dd>
                </div>
            ))}
        </dl>
    );
}

export default function EditPlace({
    organization,
    place,
    placeTypes,
}: {
    organization: Organization;
    place: Place;
    placeTypes: PlaceTypeOption[];
}) {
    const canEdit = useCan('organization.update');

    const params = { organization: organization.slug, place: place.id };

    return (
        <>
            <Head title={place.name ?? 'Location'} />

            <div className="space-y-6 p-4">
                <PlaceHeader organization={organization} place={place} />

                {canEdit ? (
                    <div className="max-w-xl space-y-10">
                        <PlaceForm
                            action={OrganizationPlaceController.update.form(
                                params,
                            )}
                            placeTypes={placeTypes}
                            place={place}
                            submitLabel="Save location"
                            idPrefix={`place-${place.id}`}
                        />

                        <div className="space-y-4 border-t pt-6">
                            <Heading
                                variant="small"
                                title="Remove this location"
                                description="Its hours are removed with it. This can't be undone."
                            />

                            <Form
                                {...OrganizationPlaceController.destroy.form(
                                    params,
                                )}
                            >
                                {({ processing }) => (
                                    <Button
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Remove location
                                    </Button>
                                )}
                            </Form>
                        </div>
                    </div>
                ) : (
                    <PlaceDetailsList place={place} />
                )}
            </div>
        </>
    );
}

EditPlace.layout = (props: { organization: Organization; place: Place }) => ({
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
        {
            title: props.place.name ?? 'Location',
            href: organizations.places.edit({
                organization: props.organization.slug,
                place: props.place.id,
            }),
        },
    ],
});
