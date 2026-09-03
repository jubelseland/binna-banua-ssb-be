<?php

test('landing page wires lenis and fade reveals onto each section', function (): void {
    $html = $this->get(route('home'))
        ->assertSuccessful()
        ->getContent();

    expect($html)
        ->toContain('data-landing')
        ->toContain('resources/js/landing.js')
        ->toContain('js-landing')
        ->toContain('data-landing-reveal')
        ->toContain('id="fitur"')
        ->toContain('id="untuk-siapa"')
        ->toContain('id="cara-kerja"');

    expect(substr_count($html, 'data-landing-reveal'))->toBeGreaterThanOrEqual(8)
        ->and(file_exists(base_path('resources/js/landing.js')))->toBeTrue()
        ->and(file_exists(base_path('resources/js/landing/smooth-scroll.js')))->toBeTrue()
        ->and(file_exists(base_path('resources/js/landing/section-reveal.js')))->toBeTrue()
        ->and(file_get_contents(base_path('resources/js/landing/smooth-scroll.js')))->toContain('new Lenis')
        ->and(file_get_contents(base_path('vite.config.js')))->toContain('resources/js/landing.js');
});
