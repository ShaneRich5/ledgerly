<?php

namespace App\Http\Controllers;

use App\Enums\PlaceType;
use App\Http\Requests\PlaceRequest;
use App\Models\Organization;
use App\Models\Place;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationPlaceController extends Controller
{
    /**
     * List the organization's locations.
     */
    public function index(Organization $organization): Response
    {
        Gate::authorize('view', $organization);

        return Inertia::render('organizations/places', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'places' => $organization->places()->orderByDesc('is_primary')->orderBy('name')->get(),
            'placeTypes' => array_map(
                fn (PlaceType $type): array => ['value' => $type->value, 'label' => ucfirst($type->value)],
                PlaceType::cases(),
            ),
            'canEdit' => Gate::allows('update', $organization),
        ]);
    }

    /**
     * Add a location to the organization.
     */
    public function store(PlaceRequest $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        DB::transaction(function () use ($request, $organization): void {
            $place = $organization->places()->create($request->validated());

            $this->keepOnlyOnePrimaryPlace($organization, $place);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Location added.')]);

        return to_route('organizations.places.index', $organization);
    }

    /**
     * Update one of the organization's locations.
     */
    public function update(PlaceRequest $request, Organization $organization, Place $place): RedirectResponse
    {
        Gate::authorize('update', $organization);

        DB::transaction(function () use ($request, $organization, $place): void {
            $place->update($request->validated());

            $this->keepOnlyOnePrimaryPlace($organization, $place);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Location updated.')]);

        return to_route('organizations.places.index', $organization);
    }

    /**
     * Remove one of the organization's locations.
     */
    public function destroy(Organization $organization, Place $place): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $place->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Location removed.')]);

        return to_route('organizations.places.index', $organization);
    }

    /**
     * An organization shows one main location, so promoting a place demotes the rest.
     */
    private function keepOnlyOnePrimaryPlace(Organization $organization, Place $place): void
    {
        if (! $place->is_primary) {
            return;
        }

        $organization->places()
            ->whereKeyNot($place->id)
            ->update(['is_primary' => false]);
    }
}
