import { Form, Head, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import OrganizationMembershipController from '@/actions/App/Http/Controllers/OrganizationMembershipController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import organizations from '@/routes/organizations';
import type { Member, MembershipRole, Organization } from '@/types';

const roleOptions: { value: MembershipRole; label: string }[] = [
    { value: 'owner', label: 'Owner' },
    { value: 'editor', label: 'Editor' },
];

const selectClasses =
    'border-input dark:bg-input/30 h-9 rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50';

export default function OrganizationMembers({
    organization,
    members,
    canManageMembers,
}: {
    organization: Organization;
    members: Member[];
    canManageMembers: boolean;
}) {
    return (
        <>
            <Head title={`${organization.name} people`} />

            <div className="space-y-8 p-4">
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="People"
                        description="Anyone here can edit this business. Owners can also add or remove people."
                    />

                    <ul className="divide-y rounded-xl border">
                        {members.map((member) => (
                            <li
                                key={member.id}
                                className="flex flex-wrap items-center justify-between gap-3 p-4"
                            >
                                <div className="min-w-0">
                                    <p className="truncate font-medium">
                                        {member.name}
                                    </p>
                                    <p className="text-muted-foreground truncate text-sm">
                                        {member.email}
                                    </p>
                                </div>

                                {canManageMembers ? (
                                    <div className="flex items-center gap-2">
                                        <label
                                            className="sr-only"
                                            htmlFor={`role-${member.id}`}
                                        >
                                            Role for {member.name}
                                        </label>

                                        <select
                                            id={`role-${member.id}`}
                                            className={selectClasses}
                                            defaultValue={member.role}
                                            onChange={(event) =>
                                                router.patch(
                                                    organizations.members.update(
                                                        {
                                                            organization:
                                                                organization.slug,
                                                            membership:
                                                                member.id,
                                                        },
                                                    ).url,
                                                    {
                                                        role: event.target
                                                            .value,
                                                    },
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            {roleOptions.map((option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ))}
                                        </select>

                                        <Form
                                            {...OrganizationMembershipController.destroy.form(
                                                {
                                                    organization:
                                                        organization.slug,
                                                    membership: member.id,
                                                },
                                            )}
                                            options={{ preserveScroll: true }}
                                        >
                                            {({ processing }) => (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    disabled={processing}
                                                    aria-label={`Remove ${member.name}`}
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </Button>
                                            )}
                                        </Form>
                                    </div>
                                ) : (
                                    <span className="text-muted-foreground text-sm capitalize">
                                        {member.role}
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>

                {canManageMembers && (
                    <div className="space-y-6">
                        <Heading
                            variant="small"
                            title="Add someone"
                            description="They need a Ledgerly account already. Invites by email are coming later."
                        />

                        <Form
                            {...OrganizationMembershipController.store.form(
                                organization.slug,
                            )}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            className="space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="email">
                                            Email address
                                        </Label>

                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            required
                                            placeholder="person@example.com"
                                        />

                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="role">Role</Label>

                                        <select
                                            id="role"
                                            name="role"
                                            className={selectClasses}
                                            defaultValue="editor"
                                        >
                                            {roleOptions.map((option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ))}
                                        </select>

                                        <InputError message={errors.role} />
                                    </div>

                                    <Button disabled={processing}>
                                        Add person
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

OrganizationMembers.layout = (props: { organization: Organization }) => ({
    breadcrumbs: [
        { title: 'Businesses', href: organizations.index() },
        {
            title: props.organization.name,
            href: organizations.edit(props.organization.slug),
        },
        {
            title: 'People',
            href: organizations.members.index(props.organization.slug),
        },
    ],
});
