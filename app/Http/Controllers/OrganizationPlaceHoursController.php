<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateOpeningHoursRequest;
use App\Models\Organization;
use App\Models\Place;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationPlaceHoursController extends Controller
{
    /**
     * Show the weekly hours editor for a location.
     */
    public function edit(Organization $organization, Place $place): Response
    {
        Gate::authorize('view', $organization);

        return Inertia::render('organizations/hours', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'place' => $place->only(['id', 'name']),
            'hours' => $place->openingHours()->orderBy('day_of_week')->get(),
            'canEdit' => Gate::allows('update', $organization),
        ]);
    }

    /**
     * Replace a location's weekly hours. The whole week is sent and saved as
     * one document rather than as individual row edits, since a change to one
     * day (e.g. splitting a shift) has no stable row to target otherwise.
     */
    public function update(UpdateOpeningHoursRequest $request, Organization $organization, Place $place): RedirectResponse
    {
        Gate::authorize('update', $organization);

        DB::transaction(function () use ($request, $place): void {
            $place->openingHours()->delete();
            $place->openingHours()->createMany($request->validated('hours', []));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Hours updated.')]);

        return to_route('organizations.places.hours.edit', [$organization, $place]);
    }
}
