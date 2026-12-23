<?php

use Laravel\Fortify\Features;

beforeEach(function (): void {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function (): void {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function (): void {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('sign-ups from one address are rate limited', function (): void {
    foreach (range(1, 5) as $attempt) {
        auth()->logout();

        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => "test{$attempt}@example.com",
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect();
    }

    auth()->logout();

    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test6@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertTooManyRequests();

    $this->assertDatabaseMissing('users', ['email' => 'test6@example.com']);
});
