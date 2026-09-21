<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show each of the user's businesses with enough status to tell them
     * what to do next, rather than just linking into a blank editor.
     */
    public function index(Request $request): Response
    {
        $memberships = $request->user()->memberships()->get()->keyBy('organization_id');

        $businesses = Organization::query()
            ->whereKey($memberships->keys())
            ->withCount('places')
            ->with('webpages')
            ->orderBy('name')
            ->get()
            ->map(fn (Organization $organization): array => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'role' => $memberships[$organization->id]->role,
                'is_profile_complete' => filled($organization->description) && $organization->places_count > 0,
                'is_page_published' => $organization->homePage()?->isPublished() ?? false,
            ]);

        return Inertia::render('dashboard', [
            'businesses' => $businesses,
        ]);
    }
}
