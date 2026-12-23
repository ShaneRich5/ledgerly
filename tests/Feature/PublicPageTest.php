<?php

use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Models\Webpage;
use Inertia\Testing\AssertableInertia as Assert;

test('anyone can view a published home page without signing in', function (): void {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->home()->published()->for($organization)->create();

    $this->get('/red-truck-coffee')->assertOk();
});

test('a home page that was never published is not found', function (): void {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->home()->for($organization)->create();

    $this->get('/red-truck-coffee')->assertNotFound();
});

test('a business with no home page at all is not found', function (): void {
    Organization::factory()->create(['slug' => 'red-truck-coffee']);

    $this->get('/red-truck-coffee')->assertNotFound();
});

test('a published page that is not marked home does not show at the bare url', function (): void {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->published()->for($organization)->create(['slug' => 'about']);

    $this->get('/red-truck-coffee')->assertNotFound();
});

test('an unpublished home page stops being visible to the public', function (): void {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    $webpage = Webpage::factory()->home()->published()->for($organization)->create();

    $this->get('/red-truck-coffee')->assertOk();

    $webpage->update(['published_content' => null, 'published_at' => null]);

    $this->get('/red-truck-coffee')->assertNotFound();
});

test('the public page never exposes unpublished draft edits', function (): void {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->home()->withUnpublishedChanges()->for($organization)->create();

    $this->get('/red-truck-coffee')
        ->assertOk()
        ->assertSee('Welcome')
        ->assertDontSee('Now serving pastries');
});

test('an unknown slug is not found', function (): void {
    $this->get('/no-such-business')->assertNotFound();
});

test('a published secondary page is reachable at its own slug', function (): void {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->published()->for($organization)->create(['slug' => 'about']);

    $this->get('/red-truck-coffee/about')->assertOk();
});

test('an unpublished secondary page is not found at its slug', function (): void {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->for($organization)->create(['slug' => 'about']);

    $this->get('/red-truck-coffee/about')->assertNotFound();
});

test('an unknown page slug on a real business is not found', function (): void {
    Organization::factory()->create(['slug' => 'red-truck-coffee']);

    $this->get('/red-truck-coffee/no-such-page')->assertNotFound();
});

test('application routes are not shadowed by the public page routes', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $this->actingAs($user)->get('/settings')->assertRedirect('/settings/profile');
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});

test('one visitor cannot flood the public pages', function (): void {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->home()->published()->for($organization)->create();

    foreach (range(1, 120) as $attempt) {
        $this->get('/red-truck-coffee')->assertOk();
    }

    $this->get('/red-truck-coffee')->assertTooManyRequests();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->get('/red-truck-coffee')
        ->assertOk();
});

test('a published page without a Contact block omits both business contacts', function (): void {
    $organization = Organization::factory()->create([
        'phone' => '+1 202-555-0100',
        'email' => 'inquiries@example.com',
    ]);
    Webpage::factory()->home()->published()->for($organization)->create();

    $this->get(route('public-page.show', $organization))->assertInertia(fn (Assert $page): Assert => $page
        ->component('public/page')
        ->missing('pageData.phone')
        ->missing('pageData.email'));
});

test('a public page sends only business contacts enabled in its published Contact blocks', function (): void {
    $organization = Organization::factory()->create([
        'phone' => '+1 202-555-0100',
        'email' => 'inquiries@example.com',
    ]);
    Webpage::factory()->published()->for($organization)->create([
        'slug' => 'contact',
        'draft_content' => [
            'content' => [
                ['type' => 'Contact', 'props' => ['id' => 'contact-1', 'showPhone' => false, 'showEmail' => true]],
            ],
        ],
        'published_content' => [
            'content' => [
                ['type' => 'Contact', 'props' => ['id' => 'contact-1', 'showPhone' => false, 'showEmail' => false]],
                ['type' => 'Contact', 'props' => ['id' => 'contact-2', 'showPhone' => true, 'showEmail' => false]],
            ],
        ],
    ]);

    $this->get(route('public-page.show-page', [$organization, 'contact']))->assertInertia(fn (Assert $page): Assert => $page
        ->component('public/page')
        ->where('pageData.phone', '+1 202-555-0100')
        ->missing('pageData.email'));
});
