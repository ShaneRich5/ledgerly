<?php

namespace App\Http\Controllers;

use App\Enums\PlaceType;
use App\Http\Requests\PlaceRequest;
use App\Models\Organization;
use App\Models\Place;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationPlaceController extends Controller
{
    /**
     * List the organization's locations, each with its week of hours so the
     * list can summarise when every location is open.
     */
    public function index(Organization $organization): Response
    {
        Gate::authorize('view', $organization);

        return Inertia::render('organizations/places/index', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'places' => $organization->places()
                ->with(['openingHours' => fn (HasMany $query) => $query->orderBy('day_of_week')->orderBy('opens_at')])
                ->orderByDesc('is_primary')
                ->orderBy('name')
                ->get(),
            'canEdit' => Gate::allows('update', $organization),
        ]);
    }

    /**
     * Show the form for adding a location.
     */
    public function create(Organization $organization): Response
    {
        Gate::authorize('update', $organization);

        return Inertia::render('organizations/places/create', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'placeTypes' => $this->placeTypeOptions(),
        ]);
    }

    /**
     * Add a location to the organization, then send the owner straight on to
     * setting its hours, since a location without hours is the usual next gap.
     */
    public function store(PlaceRequest $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $place = DB::transaction(function () use ($request, $organization): Place {
            $place = $organization->places()->create($request->validated());

            $this->keepOnlyOnePrimaryPlace($organization, $place);

            return $place;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Location added. Now set its hours.')]);

        return to_route('organizations.places.hours.edit', [$organization, $place]);
    }

    /**
     * Show one location's details.
     */
    public function edit(Organization $organization, Place $place): Response
    {
        Gate::authorize('view', $organization);

        return Inertia::render('organizations/places/edit', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'place' => $place,
            'placeTypes' => $this->placeTypeOptions(),
            'canEdit' => Gate::allows('update', $organization),
        ]);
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

        return to_route('organizations.places.edit', [$organization, $place]);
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
     * @return list<array{value: string, label: string}>
     */
    private function placeTypeOptions(): array
    {
        return array_map(
            fn (PlaceType $type): array => ['value' => $type->value, 'label' => ucfirst($type->value)],
            PlaceType::cases(),
        );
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
