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

test('opening the builder creates the page the first time', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $this->actingAs($user)
        ->get(route('organizations.page.edit', $organization))
        ->assertOk();

    expect($organization->fresh()->webpage)->not->toBeNull();
});

test('saving a draft does not change what customers see', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $webpage = Webpage::factory()->published()->for($organization)->create();
    $publishedContent = $webpage->published_content;

    $this->actingAs($user)->patch(route('organizations.page.update', $organization), [
        'draft_content' => draftContent('Work in progress'),
    ])->assertRedirect(route('organizations.page.edit', $organization));

    expect($webpage->fresh())
        ->draft_content->toBe(draftContent('Work in progress'))
        ->published_content->toBe($publishedContent);
});

test('publishing promotes the draft so customers see it', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $webpage = Webpage::factory()->for($organization)->create([
        'draft_content' => draftContent('We are open'),
    ]);

    $this->actingAs($user)
        ->post(route('organizations.page.publish', $organization))
        ->assertRedirect(route('organizations.page.edit', $organization));

    expect($webpage->fresh())
        ->published_content->toBe(draftContent('We are open'))
        ->published_at->not->toBeNull();
});

test('unpublishing takes the page offline but keeps the draft', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    $webpage = Webpage::factory()->published()->for($organization)->create();

    $this->actingAs($user)->delete(route('organizations.page.unpublish', $organization));

    expect($webpage->fresh())
        ->published_content->toBeNull()
        ->published_at->toBeNull()
        ->draft_content->not->toBeNull();
});

test('a draft without content is rejected', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();
    Webpage::factory()->for($organization)->create();

    $this->actingAs($user)
        ->patch(route('organizations.page.update', $organization), ['draft_content' => []])
        ->assertSessionHasErrors('draft_content.content');
});

test('someone who is not a member cannot edit or publish the page', function () {
    $outsider = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($organization)->create();
    Webpage::factory()->for($organization)->create();

    $this->actingAs($outsider)
        ->get(route('organizations.page.edit', $organization))
        ->assertForbidden();

    $this->actingAs($outsider)
        ->post(route('organizations.page.publish', $organization))
        ->assertForbidden();

    expect($organization->webpage->fresh()->published_at)->toBeNull();
});
