<?php

use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Models\Webpage;

test('anyone can view a published page without signing in', function () {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->published()->for($organization)->create();

    $this->get('/red-truck-coffee')->assertOk();
});

test('a page that was never published is not found', function () {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->for($organization)->create();

    $this->get('/red-truck-coffee')->assertNotFound();
});

test('a business with no page at all is not found', function () {
    Organization::factory()->create(['slug' => 'red-truck-coffee']);

    $this->get('/red-truck-coffee')->assertNotFound();
});

test('an unpublished page stops being visible to the public', function () {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    $webpage = Webpage::factory()->published()->for($organization)->create();

    $this->get('/red-truck-coffee')->assertOk();

    $webpage->update(['published_content' => null, 'published_at' => null]);

    $this->get('/red-truck-coffee')->assertNotFound();
});

test('the public page never exposes unpublished draft edits', function () {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->withUnpublishedChanges()->for($organization)->create();

    $this->get('/red-truck-coffee')
        ->assertOk()
        ->assertSee('Welcome')
        ->assertDontSee('Now serving pastries');
});

test('an unknown slug is not found', function () {
    $this->get('/no-such-business')->assertNotFound();
});

test('application routes are not shadowed by the public page route', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $this->actingAs($user)->get('/settings')->assertRedirect('/settings/profile');
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});
