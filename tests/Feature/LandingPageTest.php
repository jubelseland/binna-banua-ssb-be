<?php

it('shows the Bina Banua landing page with a login call to action', function (): void {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('Bina Banua')
        ->assertSee('images/landing/bb-logo.png')
        ->assertSee('images/landing/fcb.webp')
        ->assertDontSee('SIMS-SSB')
        ->assertSee('Masuk')
        ->assertSee(url('/app/login'))
        ->assertSee('images/landing/sec1.jpeg')
        ->assertSee('images/landing/sec3.png')
        ->assertSee('images/landing/sec4.jpeg')
        ->assertSee('images/landing/login-img.jpeg')
        ->assertSee('images/landing/sky-hero.jpg')
        ->assertSee('images/landing/clouds-photo.jpg')
        ->assertSee('data-sky-wash', false)
        ->assertSee('data-hero-sky', false)
        ->assertSee('data-splash-cursor', false)
        ->assertSee('howItWorks')
        ->assertDontSee('Welcome to the Filament Demo')
        ->assertDontSee('Shop')
        ->assertDontSee('HR')
        ->assertDontSee('Blog');
});
