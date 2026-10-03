import { Head } from '@inertiajs/react';
import OrganizationPlaceController from '@/actions/App/Http/Controllers/OrganizationPlaceController';
import Heading from '@/components/heading';
import PlaceForm from '@/components/place-form';
import organizations from '@/routes/organizations';
import type { Organization, PlaceTypeOption } from '@/types';

export default function CreatePlace({
    organization,
    placeTypes,
}: {
    organization: Organization;
    placeTypes: PlaceTypeOption[];
}) {
    return (
        <>
            <Head title="Add a location" />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title="Add a location"
                    description="Leave the address blank for online-only or roaming spots. You'll set its hours next."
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
        </>
    );
}

CreatePlace.layout = (props: { organization: Organization }) => ({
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
            title: 'Add a location',
            href: organizations.places.create(props.organization.slug),
        },
    ],
});
