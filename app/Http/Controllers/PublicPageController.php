<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Webpage;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicPageController extends Controller
{
    /**
     * Show the page served at a business's bare URL.
     */
    public function show(Organization $organization): Response
    {
        return $this->render($organization, $organization->homePage());
    }

    /**
     * Show one of a business's other pages, addressed by its own slug.
     */
    public function showPage(Organization $organization, string $slug): Response
    {
        $webpage = $organization->webpages()->where('slug', $slug)->first();

        return $this->render($organization, $webpage);
    }

    private function render(Organization $organization, ?Webpage $webpage): Response
    {
        if ($webpage === null || ! $webpage->isPublished()) {
            throw new NotFoundHttpException;
        }

        return Inertia::render('public/page', [
            'organization' => $organization->only(['name', 'slug']),
            'title' => $webpage->title,
            'content' => $webpage->published_content,
            'pageData' => $organization->toPageData(),
            'canEdit' => Gate::allows('update', $organization),
            'editUrl' => route('organizations.pages.edit', [$organization, $webpage]),
        ]);
    }
}
