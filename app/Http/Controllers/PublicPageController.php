<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Webpage;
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
        throw_if(! $webpage instanceof Webpage || ! $webpage->isPublished(), NotFoundHttpException::class);

        $pageData = $organization->toPageData();

        foreach (['phone' => 'showPhone', 'email' => 'showEmail'] as $field => $toggle) {
            if (! $this->showsContactField($webpage, $toggle)) {
                unset($pageData[$field]);
            }
        }

        return Inertia::render('public/page', [
            'organization' => $organization->only(['name', 'slug']),
            'title' => $webpage->title,
            'content' => $webpage->published_content,
            'pageData' => $pageData,
            'editUrl' => route('organizations.pages.edit', [$organization, $webpage]),
        ]);
    }

    private function showsContactField(Webpage $webpage, string $toggle): bool
    {
        $blocks = $webpage->published_content['content'] ?? null;

        return is_array($blocks) && array_any(
            $blocks,
            fn (mixed $block): bool => data_get($block, 'type') === 'Contact'
                && data_get($block, 'props.'.$toggle) === true,
        );
    }
}
