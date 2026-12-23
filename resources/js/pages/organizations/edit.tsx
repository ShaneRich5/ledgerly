import { Form, Head } from '@inertiajs/react';
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/hooks/use-can';
import organizations from '@/routes/organizations';
import type { Organization } from '@/types';

export default function EditOrganization({
    organization,
}: {
    organization: Organization;
}) {
    const canDelete = useCan('organization.delete');

    return (
        <>
            <Head title={`${organization.name} details`} />

            <div className="space-y-8 p-4">
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Business details"
                        description="What customers see on your public page"
                    />

                    <Form
                        {...OrganizationController.update.form(
                            organization.slug,
                        )}
                        options={{ preserveScroll: true }}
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
                                        defaultValue={organization.name}
                                    />

                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="slug">Page address</Label>

                                    <Input
                                        id="slug"
                                        name="slug"
                                        required
                                        defaultValue={organization.slug}
                                    />

                                    <p className="text-muted-foreground text-sm">
                                        Changing this changes the link customers
                                        use, so old links will stop working.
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
                                        defaultValue={
                                            organization.description ?? ''
                                        }
                                    />

                                    <InputError message={errors.description} />
                                </div>

                                <fieldset className="grid gap-4">
                                    <legend className="font-medium">
                                        Business contact information
                                    </legend>

                                    <p
                                        id="business-contact-help"
                                        className="text-muted-foreground text-sm"
                                    >
                                        Use contact information intended for
                                        customers. Each field appears only on
                                        published pages that enable it in a
                                        Contact block.
                                    </p>

                                    <div className="grid gap-2">
                                        <Label htmlFor="phone">
                                            Business phone
                                        </Label>

                                        <Input
                                            id="phone"
                                            name="phone"
                                            type="tel"
                                            autoComplete="tel"
                                            maxLength={50}
                                            aria-describedby="business-contact-help"
                                            defaultValue={
                                                organization.phone ?? ''
                                            }
                                        />

                                        <InputError message={errors.phone} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="email">
                                            Business email
                                        </Label>

                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            autoComplete="email"
                                            maxLength={255}
                                            aria-describedby="business-contact-help"
                                            defaultValue={
                                                organization.email ?? ''
                                            }
                                        />

                                        <InputError message={errors.email} />
                                    </div>
                                </fieldset>

                                <Button disabled={processing}>Save</Button>
                            </>
                        )}
                    </Form>
                </div>

                {canDelete && (
                    <div className="space-y-4">
                        <Heading
                            variant="small"
                            title="Delete this business"
                            description="This removes its locations, hours, and page. It cannot be undone."
                        />

                        <Dialog>
                            <DialogTrigger asChild>
                                <Button variant="destructive">
                                    Delete business
                                </Button>
                            </DialogTrigger>

                            <DialogContent>
                                <DialogTitle>
                                    Delete {organization.name}?
                                </DialogTitle>

                                <DialogDescription>
                                    Everything belonging to this business will
                                    be permanently removed, including its
                                    locations, opening hours, and public page.
                                </DialogDescription>

                                <Form
                                    {...OrganizationController.destroy.form(
                                        organization.slug,
                                    )}
                                >
                                    {({ processing }) => (
                                        <DialogFooter className="gap-2">
                                            <DialogClose asChild>
                                                <Button variant="secondary">
                                                    Cancel
                                                </Button>
                                            </DialogClose>

                                            <Button
                                                variant="destructive"
                                                disabled={processing}
                                            >
                                                Delete business
                                            </Button>
                                        </DialogFooter>
                                    )}
                                </Form>
                            </DialogContent>
                        </Dialog>
                    </div>
                )}
            </div>
        </>
    );
}

EditOrganization.layout = (props: { organization: Organization }) => ({
    breadcrumbs: [
        { title: 'Businesses', href: organizations.index() },
        {
            title: props.organization.name,
            href: organizations.edit(props.organization.slug),
        },
    ],
});
