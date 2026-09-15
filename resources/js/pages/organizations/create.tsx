import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import organizations from '@/routes/organizations';

function toSlug(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

export default function CreateOrganization() {
    const [slug, setSlug] = useState('');
    const [slugEdited, setSlugEdited] = useState(false);

    return (
        <>
            <Head title="Add a business" />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title="Add a business"
                    description="You can change any of this later"
                />

                <Form
                    {...OrganizationController.store.form()}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Business name</Label>

                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    autoFocus
                                    placeholder="Red Truck Coffee"
                                    onChange={(event) => {
                                        if (!slugEdited) {
                                            setSlug(toSlug(event.target.value));
                                        }
                                    }}
                                />

                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="slug">Page address</Label>

                                <Input
                                    id="slug"
                                    name="slug"
                                    required
                                    value={slug}
                                    onChange={(event) => {
                                        setSlugEdited(true);
                                        setSlug(event.target.value);
                                    }}
                                    placeholder="red-truck-coffee"
                                />

                                <p className="text-muted-foreground text-sm">
                                    This is the web address customers will use
                                    to find your page.
                                </p>

                                <InputError message={errors.slug} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">
                                    Short description
                                </Label>

                                <Input
                                    id="description"
                                    name="description"
                                    placeholder="Small-batch coffee from a converted fire truck"
                                />

                                <InputError message={errors.description} />
                            </div>

                            <Button disabled={processing}>
                                Create business
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CreateOrganization.layout = {
    breadcrumbs: [
        { title: 'Businesses', href: organizations.index() },
        { title: 'Add a business', href: organizations.create() },
    ],
};
