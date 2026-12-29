<?php

namespace App\Http\Controllers;

use App\Http\Requests\WebpageDetailsRequest;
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
     * List the organization's pages.
     */
    public function index(Organization $organization): Response
    {
        Gate::authorize('view', $organization);

        return Inertia::render('organizations/pages', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'pages' => $organization->webpages()->orderByDesc('is_home')->orderBy('title')->get(),
        ]);
    }

    /**
     * Create a new, empty page. The organization's very first page always
     * becomes home, since a business should never end up with no page at all
     * for its bare URL.
     */
    public function store(WebpageDetailsRequest $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $webpage = $organization->webpages()->create([
            ...$request->validated(),
            'is_home' => $organization->webpages()->doesntExist(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Page created.')]);

        return to_route('organizations.pages.edit', [$organization, $webpage]);
    }

    /**
     * Show the page builder for one of the organization's pages.
     */
    public function edit(Organization $organization, Webpage $webpage): Response
    {
        Gate::authorize('update', $organization);

        return Inertia::render('organizations/page', [
            'organization' => $organization->only(['id', 'name', 'slug']),
            'siteMap' => $organization->webpages()
                ->orderByDesc('is_home')
                ->orderBy('title')
                ->get(['id', 'title', 'slug', 'is_home', 'published_at', 'draft_content', 'published_content'])
                ->map(fn (Webpage $page): array => [
                    'id' => $page->id,
                    'title' => $page->title ?? $page->slug,
                    'is_home' => $page->is_home,
                    'status' => ! $page->isPublished() ? 'Draft' : ($page->hasUnpublishedChanges() ? 'Live with edits' : 'Live'),
                ]),
            'webpage' => [
                'id' => $webpage->id,
                'slug' => $webpage->slug,
                'title' => $webpage->title,
                'is_home' => $webpage->is_home,
                'draft_content' => $webpage->draft_content,
                'published_at' => $webpage->published_at,
                'has_unpublished_changes' => $webpage->hasUnpublishedChanges(),
            ],
            'pageData' => $organization->toPageData(),
            'publicUrl' => $webpage->is_home
                ? route('public-page.show', $organization)
                : route('public-page.show-page', [$organization, $webpage->slug]),
        ]);
    }

    /**
     * Rename a page or change its address.
     */
    public function updateDetails(WebpageDetailsRequest $request, Organization $organization, Webpage $webpage): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $webpage->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Page updated.')]);

        return to_route('organizations.pages.index', $organization);
    }

    /**
     * Save the owner's work in progress without changing what customers see.
     */
    public function update(WebpageRequest $request, Organization $organization, Webpage $webpage): RedirectResponse
    {
        Gate::authorize('update', $organization);

        // The editor's document is stored verbatim: `validated()` would strip the
        // nested block props, which vary per block type and can nest arbitrarily.
        $webpage->update([
            'title' => $request->validated('title'),
            'draft_content' => $request->input('draft_content'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft saved.')]);

        return to_route('organizations.pages.edit', [$organization, $webpage]);
    }

    /**
     * Promote the current draft so customers can see it.
     */
    public function publish(Organization $organization, Webpage $webpage): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $webpage->update([
            'published_content' => $webpage->draft_content,
            'published_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your page is live.')]);

        return to_route('organizations.pages.edit', [$organization, $webpage]);
    }

    /**
     * Take the page offline without discarding the draft.
     */
    public function unpublish(Organization $organization, Webpage $webpage): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $webpage->update([
            'published_content' => null,
            'published_at' => null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your page is no longer visible.')]);

        return to_route('organizations.pages.edit', [$organization, $webpage]);
    }

    /**
     * Make this the page served at the organization's bare URL.
     */
    public function makeHome(Organization $organization, Webpage $webpage): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $organization->webpages()->whereKeyNot($webpage->id)->update(['is_home' => false]);
        $webpage->update(['is_home' => true]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set as your home page.')]);

        return to_route('organizations.pages.index', $organization);
    }

    /**
     * Delete one of the organization's pages.
     */
    public function destroy(Organization $organization, Webpage $webpage): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $webpage->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Page deleted.')]);

        return to_route('organizations.pages.index', $organization);
    }
}
