<?php

it('shows the platform admin login with sky treatment and without Bina Banua branding', function (): void {
    $this->get('/login')
        ->assertSuccessful()
        ->assertSee('data-sky-login', false)
        ->assertSee('Sign in')
        ->assertSee('images/landing/sky-hero.jpg')
        ->assertSee('images/landing/clouds-photo.jpg')
        ->assertSee('admin@filamentphp.com')
        ->assertDontSee('Bina Banua')
        ->assertDontSee('images/landing/bb-logo.png');
});
