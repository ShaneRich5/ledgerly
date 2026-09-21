<?php

namespace App\Http\Controllers;

use App\Enums\MembershipRole;
use App\Http\Requests\OrganizationRequest;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationController extends Controller
{
    /**
     * List the organizations the user belongs to.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $memberships = $request->user()->memberships()->get()->keyBy('organization_id');

        if ($memberships->count() === 1) {
            return to_route('organizations.edit', Organization::findOrFail($memberships->keys()->first()));
        }

        $organizations = Organization::query()
            ->whereKey($memberships->keys())
            ->withCount('places')
            ->orderBy('name')
            ->get()
            ->map(fn (Organization $organization): array => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'places_count' => $organization->places_count,
                'role' => $memberships[$organization->id]->role,
            ]);

        return Inertia::render('organizations/index', [
            'organizations' => $organizations,
        ]);
    }

    /**
     * Show the form for creating an organization.
     */
    public function create(): Response
    {
        Gate::authorize('create', Organization::class);

        return Inertia::render('organizations/create');
    }

    /**
     * Store a newly created organization and make the creator its owner.
     */
    public function store(OrganizationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Organization::class);

        $organization = DB::transaction(function () use ($request): Organization {
            $organization = Organization::create($request->validated());

            $organization->memberships()->create([
                'user_id' => $request->user()->id,
                'role' => MembershipRole::Owner,
            ]);

            return $organization;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business created.')]);

        return to_route('organizations.edit', $organization);
    }

    /**
     * Show the organization's details form.
     */
    public function edit(Organization $organization): Response
    {
        Gate::authorize('update', $organization);

        return Inertia::render('organizations/edit', [
            'organization' => $organization->only(['id', 'name', 'slug', 'description']),
            'canDelete' => Gate::allows('delete', $organization),
        ]);
    }

    /**
     * Update the organization's details.
     */
    public function update(OrganizationRequest $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $organization->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business details updated.')]);

        return to_route('organizations.edit', $organization);
    }

    /**
     * Delete the organization.
     */
    public function destroy(Organization $organization): RedirectResponse
    {
        Gate::authorize('delete', $organization);

        $organization->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Business deleted.')]);

        return to_route('organizations.index');
    }
}
