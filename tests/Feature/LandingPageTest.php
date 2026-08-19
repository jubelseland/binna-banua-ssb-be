<?php

it('shows the SIMS-SSB landing page with a login call to action', function (): void {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('SIMS-SSB')
        ->assertSee('Masuk')
        ->assertSee(url('/app/login'))
        ->assertSee('images/landing/sec1.jpeg')
        ->assertSee('images/landing/sky-hero.jpg')
        ->assertSee('data-hero-sky', false)
        ->assertSee('data-splash-cursor', false)
        ->assertSee('data-section-blend', false)
        ->assertSee('howItWorks')
        ->assertDontSee('Welcome to the Filament Demo')
        ->assertDontSee('Shop')
        ->assertDontSee('HR')
        ->assertDontSee('Blog');
});
