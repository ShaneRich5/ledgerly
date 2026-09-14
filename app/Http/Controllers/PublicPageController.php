<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicPageController extends Controller
{
    /**
     * Show a business's published listing page to the public.
     */
    public function show(Organization $organization): Response
    {
        $webpage = $organization->webpage;

        if ($webpage === null || ! $webpage->isPublished()) {
            throw new NotFoundHttpException;
        }

        return Inertia::render('public/page', [
            'organization' => $organization->only(['name', 'slug']),
            'title' => $webpage->title,
            'content' => $webpage->published_content,
            'pageData' => $organization->toPageData(),
            'canEdit' => Gate::allows('update', $organization),
        ]);
    }
}
