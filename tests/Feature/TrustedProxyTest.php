<?php

test('redirects stay on https when the proxy in front terminated tls', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'ledgerly.example.com'])
        ->get(route('dashboard', absolute: false))
        ->assertRedirect('https://ledgerly.example.com/login');
});
