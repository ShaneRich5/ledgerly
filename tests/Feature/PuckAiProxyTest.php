<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

test('a guest cannot reach the proxy and spend AI credits', function (): void {
    Http::preventStrayRequests();

    // Paths under api/* render JSON rather than redirecting, which suits the
    // plugin's fetch client.
    $this->post('/api/puck/chat', ['messages' => []])
        ->assertUnauthorized();
});

test('the proxy reports unavailable when no key is configured', function (): void {
    config(['services.puck.key' => null]);
    Http::preventStrayRequests();

    $this->actingAs(User::factory()->create())
        ->post('/api/puck/chat', ['messages' => []])
        ->assertServiceUnavailable();
});

test('the request is forwarded to puck cloud with the server-side key', function (): void {
    config([
        'services.puck.key' => 'test-key',
        'services.puck.host' => 'https://cloud.example.test/api',
        'services.puck.api_version' => 'v2',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'cloud.example.test/api/chat' => Http::response('data: {"type":"text-start"}', 200),
    ]);

    $this->actingAs(User::factory()->create())
        ->post('/api/puck/chat', ['messages' => [], 'chatId' => 'abc'])
        ->assertOk()
        ->assertHeader('content-type', 'text/event-stream; charset=utf-8')
        ->assertHeader('x-vercel-ai-ui-message-stream', 'v1');

    Http::assertSent(fn ($request): bool => $request->url() === 'https://cloud.example.test/api/chat'
        && $request->hasHeader('x-api-key', 'test-key')
        && $request->hasHeader('puck-api-version', 'v2')
        && $request['chatId'] === 'abc');
});

test('the client can request design mode', function (): void {
    config([
        'services.puck.key' => 'test-key',
        'services.puck.host' => 'https://cloud.example.test/api',
    ]);

    Http::preventStrayRequests();
    Http::fake(['cloud.example.test/*' => Http::response('data: {}', 200)]);

    $this->actingAs(User::factory()->create())
        ->post('/api/puck/chat', ['messages' => [], 'mode' => 'design']);

    Http::assertSent(fn ($request): bool => $request['mode'] === 'design');
});

test('generated components can never include scripts, even in design mode', function (): void {
    config([
        'services.puck.key' => 'test-key',
        'services.puck.host' => 'https://cloud.example.test/api',
    ]);

    Http::preventStrayRequests();
    Http::fake(['cloud.example.test/*' => Http::response('data: {}', 200)]);

    $this->actingAs(User::factory()->create())
        ->post('/api/puck/chat', ['messages' => [], 'mode' => 'design']);

    Http::assertSent(fn ($request): bool => $request['designMode']['allowed'] === true
        && $request['designMode']['scripts'] === false);
});

test('nested plugin endpoints map onto the matching cloud path', function (): void {
    config([
        'services.puck.key' => 'test-key',
        'services.puck.host' => 'https://cloud.example.test/api',
    ]);

    Http::preventStrayRequests();
    Http::fake(['cloud.example.test/*' => Http::response('data: {}', 200)]);

    $this->actingAs(User::factory()->create())
        ->post('/api/puck/chat/attachments', []);

    Http::assertSent(
        fn ($request): bool => $request->url() === 'https://cloud.example.test/api/chat/attachments',
    );
});

test('an upstream failure surfaces as unavailable rather than a broken stream', function (): void {
    config([
        'services.puck.key' => 'test-key',
        'services.puck.host' => 'https://cloud.example.test/api',
    ]);

    Http::preventStrayRequests();
    Http::fake(['cloud.example.test/*' => Http::response('nope', 402)]);

    $this->actingAs(User::factory()->create())
        ->post('/api/puck/chat', ['messages' => []])
        ->assertServiceUnavailable();
});

test('each user is limited to their per-minute allowance of AI requests', function (): void {
    config([
        'services.puck.key' => 'test-key',
        'services.puck.host' => 'https://cloud.example.test/api',
        'services.puck.requests_per_minute' => 2,
    ]);

    Http::preventStrayRequests();
    Http::fake(['cloud.example.test/*' => Http::response('data: {}', 200)]);

    $user = User::factory()->create();

    $this->actingAs($user)->post('/api/puck/chat', ['messages' => []])->assertOk();
    $this->actingAs($user)->post('/api/puck/chat', ['messages' => []])->assertOk();
    $this->actingAs($user)->post('/api/puck/chat', ['messages' => []])->assertTooManyRequests();

    $this->actingAs(User::factory()->create())
        ->post('/api/puck/chat', ['messages' => []])
        ->assertOk();

    Http::assertSentCount(3);
});

test('each user is limited to their daily allowance of AI requests', function (): void {
    config([
        'services.puck.key' => 'test-key',
        'services.puck.host' => 'https://cloud.example.test/api',
        'services.puck.requests_per_day' => 1,
    ]);

    Http::preventStrayRequests();
    Http::fake(['cloud.example.test/*' => Http::response('data: {}', 200)]);

    $user = User::factory()->create();

    $this->actingAs($user)->post('/api/puck/chat', ['messages' => []])->assertOk();

    $this->travel(2)->minutes();

    $this->actingAs($user)->post('/api/puck/chat', ['messages' => []])->assertTooManyRequests();
});
