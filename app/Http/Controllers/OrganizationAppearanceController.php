<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppearanceRequest;
use App\Models\Appearance;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationAppearanceController extends Controller
{
    /**
     * List the organization's upcoming and past appearances.
     */
    public function index(Organization $organization): Response
    {
        Gate::authorize('view', $organization);

        return Inertia::render('organizations/appearances', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'appearances' => $organization->appearances()->with('place')->orderByDesc('starts_at')->get(),
            'places' => $organization->places()->orderBy('name')->get(['id', 'name']),
            'canEdit' => Gate::allows('update', $organization),
        ]);
    }

    /**
     * Add an appearance to the organization's schedule.
     */
    public function store(AppearanceRequest $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $organization->appearances()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appearance added.')]);

        return to_route('organizations.appearances.index', $organization);
    }

    /**
     * Update one of the organization's appearances.
     */
    public function update(AppearanceRequest $request, Organization $organization, Appearance $appearance): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $appearance->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appearance updated.')]);

        return to_route('organizations.appearances.index', $organization);
    }

    /**
     * Remove one of the organization's appearances.
     */
    public function destroy(Organization $organization, Appearance $appearance): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $appearance->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appearance removed.')]);

        return to_route('organizations.appearances.index', $organization);
    }
}
