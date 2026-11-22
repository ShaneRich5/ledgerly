import { Form, Head, router } from '@inertiajs/react';
import { Trash2, TriangleAlert } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { toast } from 'sonner';
import OrganizationMembershipController from '@/actions/App/Http/Controllers/OrganizationMembershipController';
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
import type {
    Member,
    MembershipRole,
    MembershipRoleOption,
    Organization,
} from '@/types';

const selectClasses =
    'border-input dark:bg-input/30 h-9 rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50';

/** Surfaces a failed role change or removal, which has no form field to show it under. */
function toastFirstError(errors: Record<string, string>) {
    const message = Object.values(errors)[0];

    if (message) {
        toast.error(message);
    }
}

export default function OrganizationMembers({
    organization,
    members,
    roles,
    assignableRoles,
    isSoleOwner,
}: {
    organization: Organization;
    members: Member[];
    roles: MembershipRoleOption[];
    assignableRoles: MembershipRole[];
    isSoleOwner: boolean;
}) {
    const canManageMembers = useCan('members.manage');

    const assignableRoleOptions = roles.filter((role) =>
        assignableRoles.includes(role.value),
    );

    const roleLabel = (value: MembershipRole) =>
        roles.find((role) => role.value === value)?.label ?? value;

    return (
        <>
            <Head title={`${organization.name} people`} />

            <div className="space-y-8 p-4">
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="People"
                        description="Everyone here can edit this business. Owners and admins can also add or remove people."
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
                                        {member.is_current_user && (
                                            <span className="text-muted-foreground font-normal">
                                                {' '}
                                                (you)
                                            </span>
                                        )}
                                    </p>
                                    <p className="text-muted-foreground truncate text-sm">
                                        {member.email}
                                    </p>
                                </div>

                                <div className="flex items-center gap-2">
                                    {member.can_update ? (
                                        <RoleSelect
                                            organization={organization}
                                            member={member}
                                            options={assignableRoleOptions}
                                            roleLabel={roleLabel}
                                        />
                                    ) : (
                                        <span className="text-muted-foreground text-sm">
                                            {roleLabel(member.role)}
                                        </span>
                                    )}

                                    {member.can_remove &&
                                        (member.is_current_user ? (
                                            <LeaveButton
                                                organization={organization}
                                                member={member}
                                                isSoleOwner={isSoleOwner}
                                            />
                                        ) : (
                                            <Form
                                                {...OrganizationMembershipController.destroy.form(
                                                    {
                                                        organization:
                                                            organization.slug,
                                                        membership: member.id,
                                                    },
                                                )}
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                                onError={toastFirstError}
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
                                        ))}
                                </div>
                            </li>
                        ))}
                    </ul>

                    <dl className="text-muted-foreground grid gap-1 text-sm">
                        {roles.map((role) => (
                            <div key={role.value}>
                                <dt className="text-foreground inline font-medium">
                                    {role.label}:
                                </dt>{' '}
                                <dd className="inline">{role.description}</dd>
                            </div>
                        ))}
                    </dl>
                </div>

                {canManageMembers && (
                    <div className="space-y-6">
                        <Heading
                            variant="small"
                            title="Add someone"
                            description="They need a Ledgerly account already. Invites by link are coming next."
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
                                            {assignableRoleOptions.map(
                                                (option) => (
                                                    <option
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {option.label}
                                                    </option>
                                                ),
                                            )}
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

/** A prominent warning block, so the risk reads as a warning and not as fine print. */
function Warning({ children }: { children: ReactNode }) {
    return (
        <div
            role="alert"
            className="border-destructive/40 bg-destructive/10 text-destructive flex gap-3 rounded-lg border p-3 text-sm"
        >
            <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0" />
            <div className="space-y-1">{children}</div>
        </div>
    );
}

function LeaveButton({
    organization,
    member,
    isSoleOwner,
}: {
    organization: Organization;
    member: Member;
    isSoleOwner: boolean;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="ghost" size="sm">
                    Leave
                </Button>
            </DialogTrigger>

            <DialogContent>
                <DialogTitle>Leave {organization.name}?</DialogTitle>

                {isSoleOwner ? (
                    <>
                        <DialogDescription>
                            You're the only owner, so you can't leave yet.
                        </DialogDescription>

                        <Warning>
                            <p>
                                A business always needs an owner. Make someone
                                else an owner first, then you can leave.
                            </p>
                        </Warning>

                        <DialogFooter>
                            <DialogClose asChild>
                                <Button variant="secondary">Got it</Button>
                            </DialogClose>
                        </DialogFooter>
                    </>
                ) : (
                    <>
                        <DialogDescription>
                            This takes effect straight away and you can't undo
                            it yourself.
                        </DialogDescription>

                        <Warning>
                            <p className="font-medium">
                                You'll lose access to:
                            </p>
                            <ul className="list-disc space-y-0.5 pl-4">
                                <li>its details, locations, hours and stops</li>
                                <li>its pages, including unpublished drafts</li>
                                {member.role === 'owner' && (
                                    <li>
                                        ownership, which the other owners keep
                                    </li>
                                )}
                            </ul>
                            <p>Only an owner or admin can add you back.</p>
                        </Warning>

                        <Form
                            {...OrganizationMembershipController.destroy.form({
                                organization: organization.slug,
                                membership: member.id,
                            })}
                            onError={toastFirstError}
                        >
                            {({ processing }) => (
                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button variant="secondary">
                                            Stay
                                        </Button>
                                    </DialogClose>

                                    <Button
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        Leave {organization.name}
                                    </Button>
                                </DialogFooter>
                            )}
                        </Form>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

/**
 * Changing someone else's role applies straight away. Changing your own asks
 * first, because stepping down can take away your ability to change it back.
 */
function RoleSelect({
    organization,
    member,
    options,
    roleLabel,
}: {
    organization: Organization;
    member: Member;
    options: MembershipRoleOption[];
    roleLabel: (role: MembershipRole) => string;
}) {
    const [selectedRole, setSelectedRole] = useState<MembershipRole>(
        member.role,
    );
    const [pendingRole, setPendingRole] = useState<MembershipRole | null>(null);

    const saveRole = (role: MembershipRole) => {
        setSelectedRole(role);
        setPendingRole(null);

        router.patch(
            organizations.members.update({
                organization: organization.slug,
                membership: member.id,
            }).url,
            { role },
            {
                preserveScroll: true,
                onError: (errors) => {
                    setSelectedRole(member.role);
                    toastFirstError(errors);
                },
            },
        );
    };

    const handleChange = (role: MembershipRole) => {
        if (member.is_current_user) {
            setPendingRole(role);

            return;
        }

        saveRole(role);
    };

    return (
        <>
            <label className="sr-only" htmlFor={`role-${member.id}`}>
                Role for {member.name}
            </label>

            <select
                id={`role-${member.id}`}
                className={selectClasses}
                value={selectedRole}
                onChange={(event) =>
                    handleChange(event.target.value as MembershipRole)
                }
            >
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>

            <Dialog
                open={pendingRole !== null}
                onOpenChange={(open) => !open && setPendingRole(null)}
            >
                <DialogContent>
                    <DialogTitle>
                        Change your own role to{' '}
                        {pendingRole && roleLabel(pendingRole)}?
                    </DialogTitle>

                    <DialogDescription>
                        This takes effect straight away.
                    </DialogDescription>

                    <Warning>
                        <p>
                            You may not be able to change it back. Someone with
                            a higher role would have to do it for you.
                        </p>
                    </Warning>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary">
                                Keep {roleLabel(member.role)}
                            </Button>
                        </DialogClose>

                        <Button
                            variant="destructive"
                            onClick={() => pendingRole && saveRole(pendingRole)}
                        >
                            Change my role
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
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
