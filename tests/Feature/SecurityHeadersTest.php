<?php

use App\Models\Organization;
use App\Models\Webpage;

test('public business pages send the baseline security headers', function (): void {
    $organization = Organization::factory()->create(['slug' => 'red-truck-coffee']);
    Webpage::factory()->home()->published()->for($organization)->create();

    $this->get('/red-truck-coffee')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
});

test('error pages send the security headers too', function (): void {
    $this->get('/no-such-business')
        ->assertNotFound()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

test('hsts is only sent over https in production', function (): void {
    $this->get('/')->assertHeaderMissing('Strict-Transport-Security');

    app()->detectEnvironment(fn (): string => 'production');

    $this->get('/')->assertHeaderMissing('Strict-Transport-Security');

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeaders(['X-Forwarded-Proto' => 'https'])
        ->get('/')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});
