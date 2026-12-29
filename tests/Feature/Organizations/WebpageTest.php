<?php

use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Models\Webpage;

function draftContent(string $heading): array
{
    return [
        'content' => [
            ['type' => 'Heading', 'props' => ['id' => 'heading-1', 'text' => $heading]],
        ],
        'root' => ['props' => []],
    ];
}

test('a member can create a page, and the first one becomes home', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $response = $this->actingAs($user)->post(route('organizations.pages.store', $organization), [
        'title' => 'Welcome',
        'slug' => 'welcome',
    ]);

    $webpage = $organization->webpages()->first();

    $response->assertRedirect(route('organizations.pages.edit', [$organization, $webpage]));
    expect($webpage)->is_home->toBeTrue();
});

test('a second page does not become home', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    Webpage::factory()->home()->for($organization)->create();

    $this->actingAs($user)->post(route('organizations.pages.store', $organization), [
        'title' => 'About us',
        'slug' => 'about',
    ]);

    $secondPage = $organization->webpages()->where('slug', 'about')->first();
    expect($secondPage->is_home)->toBeFalse();
});

test('a slug already used by this organization is rejected', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    Webpage::factory()->for($organization)->create(['slug' => 'about']);

    $this->actingAs($user)
        ->post(route('organizations.pages.store', $organization), ['title' => 'About', 'slug' => 'about'])
        ->assertSessionHasErrors('slug');
});

test('a member can rename a page and change its address', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $webpage = Webpage::factory()->for($organization)->create(['title' => 'About', 'slug' => 'about']);

    $response = $this->actingAs($user)->patch(route('organizations.pages.update-details', [$organization, $webpage]), [
        'title' => 'About us',
        'slug' => 'about-us',
    ]);

    $response->assertRedirect(route('organizations.pages.index', $organization));
    expect($webpage->fresh())
        ->title->toBe('About us')
        ->slug->toBe('about-us');
});

test('renaming a page to a slug already used by another page on the same business is rejected', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    Webpage::factory()->for($organization)->create(['slug' => 'menu']);
    $webpage = Webpage::factory()->for($organization)->create(['slug' => 'about']);

    $this->actingAs($user)
        ->patch(route('organizations.pages.update-details', [$organization, $webpage]), [
            'title' => 'About',
            'slug' => 'menu',
        ])
        ->assertSessionHasErrors('slug');

    expect($webpage->fresh()->slug)->toBe('about');
});

test('a page keeps its own slug when saved unchanged', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $webpage = Webpage::factory()->for($organization)->create(['title' => 'About', 'slug' => 'about']);

    $this->actingAs($user)
        ->patch(route('organizations.pages.update-details', [$organization, $webpage]), [
            'title' => 'About',
            'slug' => 'about',
        ])
        ->assertSessionHasNoErrors();
});

test('someone who is not a member cannot rename a page', function (): void {
    $outsider = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($organization)->create();
    $webpage = Webpage::factory()->for($organization)->create(['title' => 'About', 'slug' => 'about']);

    $this->actingAs($outsider)
        ->patch(route('organizations.pages.update-details', [$organization, $webpage]), [
            'title' => 'Hijacked',
            'slug' => 'hijacked',
        ])
        ->assertForbidden();

    expect($webpage->fresh()->title)->toBe('About');
});

test('saving a draft does not change what customers see', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $webpage = Webpage::factory()->published()->for($organization)->create();
    $publishedContent = $webpage->published_content;

    $this->actingAs($user)->patch(route('organizations.pages.update', [$organization, $webpage]), [
        'draft_content' => draftContent('Work in progress'),
    ])->assertRedirect(route('organizations.pages.edit', [$organization, $webpage]));

    expect($webpage->fresh())
        ->draft_content->toBe(draftContent('Work in progress'))
        ->published_content->toBe($publishedContent);
});

test('publishing promotes the draft so customers see it', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $webpage = Webpage::factory()->for($organization)->create([
        'draft_content' => draftContent('We are open'),
    ]);

    $this->actingAs($user)
        ->post(route('organizations.pages.publish', [$organization, $webpage]))
        ->assertRedirect(route('organizations.pages.edit', [$organization, $webpage]));

    expect($webpage->fresh())
        ->published_content->toBe(draftContent('We are open'))
        ->published_at->not->toBeNull();
});

test('unpublishing takes the page offline but keeps the draft', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $webpage = Webpage::factory()->published()->for($organization)->create();

    $this->actingAs($user)->delete(route('organizations.pages.unpublish', [$organization, $webpage]));

    expect($webpage->fresh())
        ->published_content->toBeNull()
        ->published_at->toBeNull()
        ->draft_content->not->toBeNull();
});

test('a draft without content is rejected', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $webpage = Webpage::factory()->for($organization)->create();

    $this->actingAs($user)
        ->patch(route('organizations.pages.update', [$organization, $webpage]), ['draft_content' => []])
        ->assertSessionHasErrors('draft_content.content');
});

test('someone who is not a member cannot create, edit, or publish a page', function (): void {
    $outsider = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($organization)->create();
    $webpage = Webpage::factory()->for($organization)->create();

    $this->actingAs($outsider)
        ->get(route('organizations.pages.edit', [$organization, $webpage]))
        ->assertForbidden();

    $this->actingAs($outsider)
        ->post(route('organizations.pages.publish', [$organization, $webpage]))
        ->assertForbidden();

    expect($webpage->fresh()->published_at)->toBeNull();
});

test('a member can make a different page the home page', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $wasHome = Webpage::factory()->home()->for($organization)->create();
    $newHome = Webpage::factory()->for($organization)->create();

    $this->actingAs($user)->patch(route('organizations.pages.make-home', [$organization, $newHome]));

    expect($newHome->fresh()->is_home)->toBeTrue()
        ->and($wasHome->fresh()->is_home)->toBeFalse();
});

test('a member can delete a page', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $webpage = Webpage::factory()->for($organization)->create();

    $this->actingAs($user)->delete(route('organizations.pages.destroy', [$organization, $webpage]));

    $this->assertModelMissing($webpage);
});

test('a page from another organization cannot be reached through this one', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $otherPage = Webpage::factory()->create();

    $this->actingAs($user)
        ->get(route('organizations.pages.edit', [$organization, $otherPage]))
        ->assertNotFound();
});

test('the editor site map lists only this organization’s pages without sibling documents', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $home = Webpage::factory()->for($organization)->home()->published()->create(['title' => 'Welcome']);
    $about = Webpage::factory()->for($organization)->withUnpublishedChanges()->create(['title' => 'About']);
    $services = Webpage::factory()->for($organization)->create(['title' => 'Services']);
    Webpage::factory()->create();

    foreach ([$home, $about] as $current) {
        $this->actingAs($user)->get(route('organizations.pages.edit', [$organization, $current]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('organizations/page')
                ->where('webpage.id', $current->id)
                ->has('siteMap', 3)
                ->where('siteMap.0.id', $home->id)
                ->where('siteMap.0.is_home', true)
                ->where('siteMap.0.status', 'Live')
                ->where('siteMap.1.id', $about->id)
                ->where('siteMap.1.status', 'Live with edits')
                ->where('siteMap.2.id', $services->id)
                ->where('siteMap.2.status', 'Draft')
                ->missing('siteMap.1.draft_content')
                ->missing('siteMap.1.published_content')
            );
    }
});
