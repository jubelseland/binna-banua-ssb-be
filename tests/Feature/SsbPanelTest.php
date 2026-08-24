<?php

use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Illuminate\Support\Facades\Route;

it('shows the ssb panel login page', function (): void {
    $this->get('/app/login')
        ->assertSuccessful()
        ->assertSee('data-sky-login', false)
        ->assertSee('Bina Banua')
        ->assertSee('Selamat datang')
        ->assertSee('Masuk')
        ->assertSee('images/landing/login-img.jpeg')
        ->assertSee('images/landing/clouds-photo.jpg')
        ->assertSeeInOrder([
            'images/landing/bb-logo.png',
            '×',
            'images/landing/fcb.webp',
            'Bina Banua',
        ])
        ->assertSee('brand-marks', false)
        ->assertSee('Rapikan operasional lapangan.')
        ->assertSee('Sistem operasional SSB')
        ->assertDontSee('sky-login-cloud-strip-slow', false)
        ->assertDontSee('admin@filamentphp.com');
});

it('does not register a public signup route on the ssb panel', function (): void {
    expect(Route::has('filament.ssb.auth.register'))->toBeFalse();
});

it('configures the ssb panel branding and navigation groups', function (): void {
    $panel = Filament::getPanel('ssb');

    expect($panel->getBrandName())->toBe('SIMS-SSB')
        ->and($panel->getNavigationGroups())->toBe(['Operasional', 'Pengaturan']);
});

it('lets an ssb admin open their tenant dashboard', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(Dashboard::getUrl(panel: 'ssb', tenant: $user->tenant))
        ->assertSuccessful();
});

it('forbids pelatih from the ssb panel', function (): void {
    $user = User::factory()->pelatih()->create();

    $this->actingAs($user)
        ->get(Dashboard::getUrl(panel: 'ssb', tenant: $user->tenant))
        ->assertForbidden();
});

it('forbids inactive admins from the ssb panel', function (): void {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)
        ->get(Dashboard::getUrl(panel: 'ssb', tenant: $user->tenant))
        ->assertForbidden();
});

it('forbids admins without a tenant from the ssb panel', function (): void {
    $user = User::factory()->withoutTenant()->create();

    $this->actingAs($user)
        ->get('/app')
        ->assertForbidden();
});

it('forbids accessing another tenant slug', function (): void {
    $user = User::factory()->create();
    $otherTenant = Tenant::factory()->create();

    $this->actingAs($user)
        ->get(Dashboard::getUrl(panel: 'ssb', tenant: $otherTenant))
        ->assertNotFound();
});
