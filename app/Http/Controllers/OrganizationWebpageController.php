<?php

namespace App\Http\Controllers;

use App\Http\Requests\WebpageRequest;
use App\Models\Organization;
use App\Models\Webpage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationWebpageController extends Controller
{
    /**
     * Show the page builder for the organization's listing page.
     */
    public function edit(Organization $organization): Response
    {
        Gate::authorize('update', $organization);

        $webpage = $this->webpageFor($organization);

        return Inertia::render('organizations/page', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'webpage' => [
                'title' => $webpage->title,
                'draft_content' => $webpage->draft_content,
                'published_at' => $webpage->published_at,
                'has_unpublished_changes' => $webpage->hasUnpublishedChanges(),
            ],
            'pageData' => $organization->toPageData(),
            'publicUrl' => route('public-page.show', $organization),
        ]);
    }

    /**
     * Save the owner's work in progress without changing what customers see.
     */
    public function update(WebpageRequest $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        // The editor's document is stored verbatim: `validated()` would strip the
        // nested block props, which vary per block type and can nest arbitrarily.
        $this->webpageFor($organization)->update([
            'title' => $request->validated('title'),
            'draft_content' => $request->input('draft_content'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft saved.')]);

        return to_route('organizations.page.edit', $organization);
    }

    /**
     * Promote the current draft so customers can see it.
     */
    public function publish(Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $webpage = $this->webpageFor($organization);

        $webpage->update([
            'published_content' => $webpage->draft_content,
            'published_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your page is live.')]);

        return to_route('organizations.page.edit', $organization);
    }

    /**
     * Take the page offline without discarding the draft.
     */
    public function unpublish(Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $this->webpageFor($organization)->update([
            'published_content' => null,
            'published_at' => null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your page is no longer visible.')]);

        return to_route('organizations.page.edit', $organization);
    }

    /**
     * A page is created the first time an owner opens the builder.
     */
    private function webpageFor(Organization $organization): Webpage
    {
        return $organization->webpage()->firstOrCreate([]);
    }
}
