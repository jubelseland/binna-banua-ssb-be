<?php

use App\Models\User;
use App\Support\SidebarMascot;
use Filament\Facades\Filament;

test('sidebar mascot lists the public maskot images', function (): void {
    $files = SidebarMascot::files();

    expect($files)->not->toBeEmpty()
        ->and(collect($files)->map(fn (string $path): string => basename($path))->all())
        ->toContain('1.png', '2.png', '3.png');
});

test('sidebar mascot picks a public url from the maskot folder', function (): void {
    $url = SidebarMascot::randomUrl();

    expect($url)->toBeString()
        ->and($url)->toContain('/images/maskot/')
        ->and(in_array(basename((string) $url), ['1.png', '2.png', '3.png'], true))->toBeTrue();
});

test('sidebar account footer renders the dark card, profile, logout, and mascot overlay', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    $html = view('filament.ssb.sidebar-account-footer', [
        'user' => new User([
            'name' => 'Dewi Atmaja',
            'email' => 'dewi.admin@example.com',
        ]),
        'roleName' => 'Administrator',
        'mascotUrl' => asset('images/maskot/2.png'),
        'initials' => 'DA',
    ])->render();

    expect($html)
        ->toContain('ssb-sidebar-user-card')
        ->toContain('ssb-sidebar-user-card__surface')
        ->toContain('ssb-sidebar-user-card__mascot')
        ->toContain('/images/maskot/2.png')
        ->toContain('Dewi Atmaja')
        ->toContain('dewi.admin@example.com')
        ->toContain('Administrator')
        ->toContain('Keluar')
        ->toContain('>DA</div>');

    expect(file_get_contents(base_path('resources/css/filament/ssb/theme.css')))
        ->toContain('ssb-sidebar-user-card__surface')
        ->toContain('isolation: isolate')
        ->toContain('ssb-sidebar-user-card__mascot')
        ->toContain('#002454')
        ->toContain('rgb(252 180 0')
        ->toContain('#d80018')
        ->not->toContain('#061b15')
        ->not->toContain('#fee2e2');
});
