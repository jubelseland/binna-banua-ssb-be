<?php

use App\Models\Tenant;
use App\Models\User;
use Filament\Enums\DatabaseNotificationsPosition;
use Filament\Enums\GlobalSearchPosition;
use Filament\Enums\UserMenuPosition;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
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

it('does not register an empty settings page', function (): void {
    expect(Route::has('filament.ssb.pages.settings'))->toBeFalse();
});

it('does not register the removed violations module', function (): void {
    expect(Route::has('filament.ssb.resources.violations.index'))->toBeFalse();

    $this->getJson('/api/v1/violations')->assertNotFound();
});

it('configures the ssb panel branding and navigation groups', function (): void {
    $panel = Filament::getPanel('ssb');

    expect($panel->getBrandName())->toBe('SIMS-SSB')
        ->and(array_map(
            fn (NavigationGroup | string $group): string => $group instanceof NavigationGroup ? $group->getLabel() : $group,
            $panel->getNavigationGroups(),
        ))->toBe(['Data Master', 'Kegiatan SSB', 'Akun & Akses'])
        ->and($panel->hasTopbar())->toBeFalse()
        ->and($panel->isSidebarCollapsibleOnDesktop())->toBeTrue()
        ->and($panel->getSidebarWidth())->toBe('18rem')
        ->and($panel->getCollapsedSidebarWidth())->toBe('4rem')
        ->and($panel->getUserMenuPosition())->toBe(UserMenuPosition::Sidebar)
        ->and($panel->hasTenantMenu())->toBeFalse()
        ->and($panel->getGlobalSearchPosition())->toBe(GlobalSearchPosition::Sidebar)
        ->and($panel->hasDatabaseNotifications())->toBeTrue()
        ->and($panel->getDatabaseNotificationsPosition())->toBe(DatabaseNotificationsPosition::Topbar)
        ->and($panel->getGlobalSearchProvider())->not->toBeNull()
        ->and($panel->getBrandLogo())->not->toBeNull();
});

it('lets an ssb admin open their tenant dashboard', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(Dashboard::getUrl(panel: 'ssb', tenant: $user->tenant))
        ->assertSuccessful()
        ->assertSee('ssb-page-toolbar')
        ->assertSee('ssb-navigation-search')
        ->assertSee('ssb-toolbar-action')
        ->assertSee('ssb-notification-menu')
        ->assertSee('ssb-tour-help')
        ->assertSee('Panduan singkat')
        ->assertSee('ssb-tour-notifications')
        ->assertSee('ssb-tour-data-master')
        ->assertSee('ssb-tour-kegiatan-ssb')
        ->assertSee('ssb-tour-akun-akses')
        ->assertSee('fi-topbar-database-notifications-btn')
        ->assertSee('global-search-modal')
        ->assertSee('ssb-brand-logo--tenant')
        ->assertSee('Data Master')
        ->assertSee('Kegiatan SSB')
        ->assertSee('Akun &amp; Akses', false)
        ->assertSee('fi-sidebar-item-grouped-border')
        ->assertSee('Tren Kehadiran Siswa')
        ->assertSee('Status Siswa')
        ->assertSee('Pendaftaran Siswa Baru')
        ->assertSee('Agenda latihan hari ini')
        ->assertSee('ssb-operations-snapshot__table')
        ->assertSee('images/landing/bb-logo.png')
        ->assertSee('images/landing/fcb.webp')
        ->assertSee('ssb-sidebar-collapse-toggle')
        ->assertSee('ssb-sidebar-collapse-toggle__logo')
        ->assertSee('ssb-sidebar-logout')
        ->assertDontSee('fi-tenant-menu-trigger')
        ->assertSee('fi-sidebar-close-overlay')
        ->assertSee('aria-controls="fi-main-sidebar"', false);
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
