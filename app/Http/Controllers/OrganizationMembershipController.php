<?php

namespace App\Http\Controllers;

use App\Enums\MembershipRole;
use App\Http\Requests\StoreMembershipRequest;
use App\Http\Requests\UpdateMembershipRequest;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationMembershipController extends Controller
{
    /**
     * List the people who can manage the organization.
     */
    public function index(Organization $organization): Response
    {
        Gate::authorize('view', $organization);

        $members = $organization->memberships()
            ->with('user')
            ->get()
            ->map(fn (Membership $membership): array => [
                'id' => $membership->id,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'role' => $membership->role,
            ]);

        return Inertia::render('organizations/members', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'members' => $members,
            'canManageMembers' => Gate::allows('manageMembers', $organization),
        ]);
    }

    /**
     * Add an existing user to the organization.
     */
    public function store(StoreMembershipRequest $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('manageMembers', $organization);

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
        Gate::authorize('manageMembers', $organization);

        $membership->update([
            'role' => $request->enum('role', MembershipRole::class),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member role updated.')]);

        return to_route('organizations.members.index', $organization);
    }

    /**
     * Remove a member from the organization.
     */
    public function destroy(Organization $organization, Membership $membership): RedirectResponse
    {
        Gate::authorize('manageMembers', $organization);

        if ($this->isTheLastOwner($membership)) {
            return back()->withErrors([
                'membership' => __('An organization must always have at least one owner.'),
            ]);
        }

        $membership->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member removed.')]);

        return to_route('organizations.members.index', $organization);
    }

    private function isTheLastOwner(Membership $membership): bool
    {
        return $membership->role === MembershipRole::Owner
            && $membership->organization->memberships()->owners()->count() === 1;
    }
}
