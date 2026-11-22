<?php

namespace App\Http\Controllers;

use App\Enums\MembershipRole;
use App\Http\Requests\StoreMembershipRequest;
use App\Http\Requests\UpdateMembershipRequest;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationMembershipController extends Controller
{
    /**
     * List the people who can manage the organization.
     */
    public function index(Request $request, Organization $organization): Response
    {
        Gate::authorize('view', $organization);

        $organization->load('memberships.user');

        $members = $organization->memberships
            ->each(fn (Membership $membership): Membership => $membership->setRelation('organization', $organization))
            ->map(fn (Membership $membership): array => [
                'id' => $membership->id,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'role' => $membership->role,
                'is_current_user' => $membership->user_id === $request->user()->id,
                'can_update' => Gate::allows('update', $membership),
                'can_remove' => Gate::allows('delete', $membership),
            ]);

        return Inertia::render('organizations/members', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'members' => $members,
            'roles' => collect(MembershipRole::cases())->map(fn (MembershipRole $role): array => [
                'value' => $role,
                'label' => $role->label(),
                'description' => $role->description(),
            ]),
            'assignableRoles' => $organization->membershipFor($request->user())?->role->assignableRoles() ?? [],
            'isSoleOwner' => $organization->membershipFor($request->user())?->isLastOwner() ?? false,
        ]);
    }

    /**
     * Add an existing user to the organization.
     */
    public function store(StoreMembershipRequest $request, Organization $organization): RedirectResponse
    {
        $user = User::where('email', $request->string('email'))->firstOrFail();

        $organization->memberships()->create([
            'user_id' => $user->id,
            'role' => $request->enum('role', MembershipRole::class),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member added.')]);

        return to_route('organizations.members.index', $organization);
    }

    /**
     * Change a member's role.
     */
    public function update(UpdateMembershipRequest $request, Organization $organization, Membership $membership): RedirectResponse
    {
        $membership->update([
            'role' => $request->enum('role', MembershipRole::class),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member role updated.')]);

        return to_route('organizations.members.index', $organization);
    }

    /**
     * Remove a member from the organization, or let a member leave it.
     */
    public function destroy(Request $request, Organization $organization, Membership $membership): RedirectResponse
    {
        Gate::authorize('delete', $membership);

        if ($membership->isLastOwner()) {
            return back()->withErrors([
                'membership' => __('An organization must always have at least one owner.'),
            ]);
        }

        $membership->delete();

        if ($membership->user_id === $request->user()->id) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('You left :name.', ['name' => $organization->name])]);

            return to_route('organizations.index');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member removed.')]);

        return to_route('organizations.members.index', $organization);
    }
}
