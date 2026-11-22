import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import OrganizationWebpageController from '@/actions/App/Http/Controllers/OrganizationWebpageController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/hooks/use-can';
import organizations from '@/routes/organizations';
import type { Organization } from '@/types';

type PageSummary = {
    id: string;
    slug: string;
    title: string | null;
    is_home: boolean;
    published_at: string | null;
};

function toSlug(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function PageDetailsForm({
    organization,
    page,
}: {
    organization: Organization;
    page: PageSummary;
}) {
    const fieldId = (name: string) => `page-${page.id}-${name}`;

    return (
        <Form
            {...OrganizationWebpageController.updateDetails.form({
                organization: organization.slug,
                webpage: page.id,
            })}
            options={{ preserveScroll: true }}
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor={fieldId('title')}>Page title</Label>

                        <Input
                            id={fieldId('title')}
                            name="title"
                            required
                            defaultValue={page.title ?? ''}
                        />

                        <InputError message={errors.title} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor={fieldId('slug')}>Page address</Label>

                        <Input
                            id={fieldId('slug')}
                            name="slug"
                            required
                            defaultValue={page.slug}
                        />

                        <p className="text-muted-foreground text-sm">
                            {page.is_home
                                ? "This is your home page, so its address isn't used in its URL yet — changing it here won't move your live page."
                                : `Changing this changes the link customers use, so old links will stop working.`}
                        </p>

                        <InputError message={errors.slug} />
                    </div>

                    <Button size="sm" disabled={processing}>
                        Save
                    </Button>
                </>
            )}
        </Form>
    );
}

export default function OrganizationPages({
    organization,
    pages,
}: {
    organization: Organization;
    pages: PageSummary[];
}) {
    const canEdit = useCan('organization.update');

    const [slug, setSlug] = useState('');
    const [slugEdited, setSlugEdited] = useState(false);

    return (
        <>
            <Head title={`${organization.name} pages`} />

            <div className="space-y-8 p-4">
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Pages"
                        description="Your public listing page, plus any others you want customers to find. One page is always your home page."
                    />

                    {pages.length === 0 ? (
                        <div className="rounded-xl border border-dashed p-8 text-center">
                            <p className="text-muted-foreground text-sm">
                                No pages yet. Create your first one below — it
                                will automatically become your home page.
                            </p>
                        </div>
                    ) : (
                        <ul className="space-y-3">
                            {pages.map((page) => (
                                <li key={page.id} className="rounded-xl border">
                                    <details className="group">
                                        <summary className="flex cursor-pointer items-center justify-between gap-3 p-4">
                                            <div className="min-w-0">
                                                <p className="flex items-center gap-2 font-medium">
                                                    <span className="truncate">
                                                        {page.title ??
                                                            'Untitled page'}
                                                    </span>

                                                    {page.is_home && (
                                                        <Badge variant="outline">
                                                            Home
                                                        </Badge>
                                                    )}

                                                    {page.published_at ? (
                                                        <Badge variant="secondary">
                                                            Live
                                                        </Badge>
                                                    ) : (
                                                        <Badge variant="outline">
                                                            Draft
                                                        </Badge>
                                                    )}
                                                </p>

                                                <p className="text-muted-foreground mt-0.5 truncate text-sm">
                                                    /
                                                    {page.is_home
                                                        ? ''
                                                        : page.slug}
                                                </p>
                                            </div>

                                            <span className="text-muted-foreground shrink-0 text-sm">
                                                {canEdit
                                                    ? 'Edit details'
                                                    : 'Details'}
                                            </span>
                                        </summary>

                                        <div className="space-y-6 border-t p-4">
                                            <Button
                                                variant="secondary"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={organizations.pages.edit(
                                                        {
                                                            organization:
                                                                organization.slug,
                                                            webpage: page.id,
                                                        },
                                                    )}
                                                >
                                                    Open page builder
                                                </Link>
                                            </Button>

                                            {canEdit ? (
                                                <>
                                                    <PageDetailsForm
                                                        organization={
                                                            organization
                                                        }
                                                        page={page}
                                                    />

                                                    <div className="flex items-center gap-2">
                                                        {!page.is_home && (
                                                            <Button
                                                                variant="ghost"
                                                                size="sm"
                                                                onClick={() =>
                                                                    router.patch(
                                                                        organizations.pages.makeHome(
                                                                            {
                                                                                organization:
                                                                                    organization.slug,
                                                                                webpage:
                                                                                    page.id,
                                                                            },
                                                                        ).url,
                                                                        {},
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                Make home
                                                            </Button>
                                                        )}

                                                        <Form
                                                            {...OrganizationWebpageController.destroy.form(
                                                                {
                                                                    organization:
                                                                        organization.slug,
                                                                    webpage:
                                                                        page.id,
                                                                },
                                                            )}
                                                            options={{
                                                                preserveScroll: true,
                                                            }}
                                                        >
                                                            {({
                                                                processing,
                                                            }) => (
                                                                <Button
                                                                    variant="outline"
                                                                    size="sm"
                                                                    disabled={
                                                                        processing
                                                                    }
                                                                >
                                                                    Delete this
                                                                    page
                                                                </Button>
                                                            )}
                                                        </Form>
                                                    </div>
                                                </>
                                            ) : null}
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
                            title="Add a page"
                            description="You can build its content in the page builder right after"
                        />

                        <Form
                            {...OrganizationWebpageController.store.form(
                                organization.slug,
                            )}
                            resetOnError
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="title">
                                            Page title
                                        </Label>

                                        <Input
                                            id="title"
                                            name="title"
                                            required
                                            placeholder="About us"
                                            onChange={(event) => {
                                                if (!slugEdited) {
                                                    setSlug(
                                                        toSlug(
                                                            event.target.value,
                                                        ),
                                                    );
                                                }
                                            }}
                                        />

                                        <InputError message={errors.title} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="slug">
                                            Page address
                                        </Label>

                                        <Input
                                            id="slug"
                                            name="slug"
                                            required
                                            value={slug}
                                            onChange={(event) => {
                                                setSlugEdited(true);
                                                setSlug(event.target.value);
                                            }}
                                            placeholder="about-us"
                                        />

                                        <p className="text-muted-foreground text-sm">
                                            {pages.length === 0
                                                ? "This won't be used yet — your first page becomes your home page at your main address."
                                                : `Customers will find this at /${organization.slug}/${slug || '...'}`}
                                        </p>

                                        <InputError message={errors.slug} />
                                    </div>

                                    <Button disabled={processing}>
                                        Create page
                                    </Button>
                                </>
                            )}
                        </Form>
                    </div>
                )}
            </div>
        </>
    );
}

OrganizationPages.layout = (props: { organization: Organization }) => ({
    breadcrumbs: [
        { title: 'Businesses', href: organizations.index() },
        {
            title: props.organization.name,
            href: organizations.edit(props.organization.slug),
        },
        {
            title: 'Pages',
            href: organizations.pages.index(props.organization.slug),
        },
    ],
});
