<?php

it('adds security headers to application responses', function (): void {
    $response = $this->get('/up')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'geolocation=(self), camera=(self), microphone=()')
        ->assertHeader('Content-Security-Policy');

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain('https://cdnjs.cloudflare.com')
        ->toContain('https://maps.google.com');
});

it('adds HSTS only to secure responses', function (): void {
    $this->get('/up')
        ->assertHeaderMissing('Strict-Transport-Security');

    $this->get('https://localhost/up')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});
