<?php

use App\Enums\MembershipRole;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Route;

test('the organizations page lists only organizations the user belongs to', function (): void {
    $user = User::factory()->create();
    $theirs = Organization::factory()->create(['name' => 'Red Truck Coffee']);
    $alsoTheirs = Organization::factory()->create(['name' => 'Blue Door Bakery']);
    Organization::factory()->create(['name' => 'Someone Elses Diner']);
    Membership::factory()->for($user)->for($theirs)->create();
    Membership::factory()->for($user)->for($alsoTheirs)->create();

    $response = $this->actingAs($user)->get(route('organizations.index'));

    $response->assertOk()
        ->assertSee('Red Truck Coffee')
        ->assertSee('Blue Door Bakery')
        ->assertDontSee('Someone Elses Diner');
});

test('a user with a single organization goes straight to it', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $this->actingAs($user)
        ->get(route('organizations.index'))
        ->assertRedirect(route('organizations.edit', $organization));
});

test('organizations are addressed by slug rather than id', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Membership::factory()->for($user)->for($organization)->create();

    expect(route('organizations.edit', $organization))
        ->toContain('/organizations/red-truck-coffee')
        ->not->toContain("/organizations/{$organization->id}");

    $this->actingAs($user)
        ->get('/organizations/red-truck-coffee')
        ->assertOk();
});

test('creating an organization makes the creator its owner', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('organizations.store'), [
        'name' => 'Red Truck Coffee',
        'slug' => 'red-truck-coffee',
        'description' => 'Small-batch coffee',
    ]);

    $organization = Organization::firstWhere('slug', 'red-truck-coffee');

    $response->assertRedirect(route('organizations.edit', $organization));

    $this->assertDatabaseHas('memberships', [
        'user_id' => $user->id,
        'organization_id' => $organization->id,
        'role' => MembershipRole::Owner->value,
    ]);
});

test('a slug that is already taken is rejected', function (): void {
    $user = User::factory()->create();
    Organization::factory()->create(['slug' => 'red-truck-coffee']);

    $response = $this->actingAs($user)->post(route('organizations.store'), [
        'name' => 'Red Truck Coffee',
        'slug' => 'red-truck-coffee',
    ]);

    $response->assertSessionHasErrors('slug');
    expect(Organization::where('slug', 'red-truck-coffee')->count())->toBe(1);
});

test('a member can update the organization details', function (): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->for($user)->for($organization)->create();

    $response = $this->actingAs($user)->patch(route('organizations.update', $organization), [
        'name' => 'Red Truck Coffee',
        'slug' => 'red-truck-coffee',
        'description' => 'Now serving pastries',
    ]);

    $response->assertRedirect(route('organizations.edit', $organization->fresh()));

    expect($organization->fresh())
        ->name->toBe('Red Truck Coffee')
        ->slug->toBe('red-truck-coffee')
        ->description->toBe('Now serving pastries');
});

test('someone who is not a member cannot view or update the organization', function (): void {
    $outsider = User::factory()->create();
    $organization = Organization::factory()->create(['name' => 'Red Truck Coffee']);
    Membership::factory()->for($organization)->create();

    $this->actingAs($outsider)
        ->get(route('organizations.edit', $organization))
        ->assertForbidden();

    $this->actingAs($outsider)
        ->patch(route('organizations.update', $organization), [
            'name' => 'Hijacked',
            'slug' => 'hijacked',
        ])
        ->assertForbidden();

    expect($organization->fresh()->name)->toBe('Red Truck Coffee');
});

test('an editor cannot delete the organization but an owner can', function (): void {
    $owner = User::factory()->create();
    $editor = User::factory()->create();
    $organization = Organization::factory()->create();
    Membership::factory()->owner()->for($owner)->for($organization)->create();
    Membership::factory()->for($editor)->for($organization)->create();

    $this->actingAs($editor)
        ->delete(route('organizations.destroy', $organization))
        ->assertForbidden();

    $this->assertModelExists($organization);

    $this->actingAs($owner)
        ->delete(route('organizations.destroy', $organization))
        ->assertRedirect(route('organizations.index'));

    $this->assertDatabaseMissing('organizations', ['id' => $organization->id]);
});

test('guests are redirected to login', function (): void {
    $organization = Organization::factory()->create();

    $this->get(route('organizations.edit', $organization))->assertRedirect(route('login'));
});

test('reserved page addresses cannot be created or renamed to', function (string $slug): void {
    $user = User::factory()->create();
    $organization = Organization::factory()->create(['slug' => 'existing-business']);
    Membership::factory()->for($user)->for($organization)->create();

    $payload = ['name' => 'Test business', 'slug' => $slug];
    $error = ['slug' => 'That page address is already used by Ledgerly. Try another.'];

    $this->actingAs($user)->post(route('organizations.store'), $payload)
        ->assertSessionHasErrors($error);

    $this->actingAs($user)->patch(route('organizations.update', $organization), $payload)
        ->assertSessionHasErrors($error);

    $this->assertDatabaseMissing('organizations', ['slug' => $slug]);
    expect($organization->fresh()->slug)->toBe('existing-business');
})->with([
    'dashboard', 'email', 'forgot-password', 'login', 'organizations', 'passkeys',
    'register', 'reset-password', 'settings', 'storage', 'two-factor-challenge', 'up', 'user',
    'admin', 'api', 'assets', 'build', 'robots', 'sitemap', 'www', 'SeTTings',
]);

test('a new platform route reserves its first path segment automatically', function (): void {
    Route::get('new-platform-area/tools', fn () => response()->noContent());

    $this->actingAs(User::factory()->create())
        ->post(route('organizations.store'), ['name' => 'New platform area', 'slug' => 'new-platform-area'])
        ->assertSessionHasErrors(['slug' => 'That page address is already used by Ledgerly. Try another.']);
});
