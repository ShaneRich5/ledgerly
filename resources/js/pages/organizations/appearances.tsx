import { Form, Head } from '@inertiajs/react';
import OrganizationAppearanceController from '@/actions/App/Http/Controllers/OrganizationAppearanceController';
import AppearanceForm from '@/components/appearance-form';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import organizations from '@/routes/organizations';
import type { Appearance, Organization } from '@/types';

function isPast(appearance: Appearance): boolean {
    return new Date(appearance.ends_at ?? appearance.starts_at) < new Date();
}

function formatDate(value: string): string {
    return new Date(value).toLocaleString(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

export default function OrganizationAppearances({
    organization,
    appearances,
    places,
}: {
    organization: Organization;
    appearances: Appearance[];
    places: { id: string; name: string | null }[];
}) {
    const canEdit = useCan('organization.update');

    return (
        <>
            <Head title={`${organization.name} appearances`} />

            <div className="space-y-8 p-4">
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Upcoming appearances"
                        description="For a business that shows up in a different place each time. Add a location under Locations instead if you trade from the same spot every week."
                    />

                    {appearances.length === 0 ? (
                        <div className="rounded-xl border border-dashed p-8 text-center">
                            <p className="text-muted-foreground text-sm">
                                No appearances yet. Add your next one below.
                            </p>
                        </div>
                    ) : (
                        <ul className="space-y-3">
                            {appearances.map((appearance) => (
                                <li
                                    key={appearance.id}
                                    className="rounded-xl border"
                                >
                                    <details className="group">
                                        <summary className="flex cursor-pointer items-center justify-between gap-3 p-4">
                                            <div className="min-w-0">
                                                <p className="flex items-center gap-2 font-medium">
                                                    <span className="truncate">
                                                        {appearance.location_name ??
                                                            appearance.place
                                                                ?.name ??
                                                            'Unnamed location'}
                                                    </span>

                                                    {isPast(appearance) && (
                                                        <Badge variant="outline">
                                                            Past
                                                        </Badge>
                                                    )}
                                                </p>

                                                <p className="text-muted-foreground mt-0.5 truncate text-sm">
                                                    {formatDate(
                                                        appearance.starts_at,
                                                    )}
                                                </p>
                                            </div>

                                            <span className="text-muted-foreground shrink-0 text-sm">
                                                {canEdit ? 'Edit' : 'Details'}
                                            </span>
                                        </summary>

                                        <div className="space-y-6 border-t p-4">
                                            {canEdit ? (
                                                <>
                                                    <AppearanceForm
                                                        action={OrganizationAppearanceController.update.form(
                                                            {
                                                                organization:
                                                                    organization.slug,
                                                                appearance:
                                                                    appearance.id,
                                                            },
                                                        )}
                                                        places={places}
                                                        appearance={appearance}
                                                        submitLabel="Save appearance"
                                                        idPrefix={`appearance-${appearance.id}`}
                                                    />

                                                    <Form
                                                        {...OrganizationAppearanceController.destroy.form(
                                                            {
                                                                organization:
                                                                    organization.slug,
                                                                appearance:
                                                                    appearance.id,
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
                                                                appearance
                                                            </Button>
                                                        )}
                                                    </Form>
                                                </>
                                            ) : (
                                                appearance.notes && (
                                                    <p className="text-muted-foreground text-sm">
                                                        {appearance.notes}
                                                    </p>
                                                )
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
                            title="Add an appearance"
                            description="Pick one of your locations, or describe a one-off spot"
                        />

                        <AppearanceForm
                            action={OrganizationAppearanceController.store.form(
                                organization.slug,
                            )}
                            places={places}
                            submitLabel="Add appearance"
                            idPrefix="new-appearance"
                        />
                    </div>
                )}
            </div>
        </>
    );
}

OrganizationAppearances.layout = (props: { organization: Organization }) => ({
    breadcrumbs: [
        { title: 'Businesses', href: organizations.index() },
        {
            title: props.organization.name,
            href: organizations.edit(props.organization.slug),
        },
        {
            title: 'Appearances',
            href: organizations.appearances.index(props.organization.slug),
        },
    ],
});
