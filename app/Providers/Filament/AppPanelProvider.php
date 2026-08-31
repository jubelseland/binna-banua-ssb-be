<?php

namespace App\Providers\Filament;

use App\Filament\App\Pages\TenantProfile;
use App\Filament\Pages\Auth\SsbLogin;
use App\Filament\Pages\Dashboard;
use App\Models\Tenant;
use CharrafiMed\GlobalSearchModal\GlobalSearchModalPlugin;
use Filament\Enums\DatabaseNotificationsPosition;
use Filament\Enums\GlobalSearchPosition;
use Filament\Enums\UserMenuPosition;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('ssb')
            ->path('app')
            ->login(SsbLogin::class)
            ->passwordReset()
            ->brandName('SIMS-SSB')
            ->viteTheme('resources/css/filament/ssb/theme.css')
            ->darkMode(false)
            ->topbar(false)
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('18rem')
            ->collapsedSidebarWidth('4rem')
            ->brandLogo(fn (): View => view('filament.ssb.logo'))
            ->brandLogoHeight('2.5rem')
            ->globalSearch(position: GlobalSearchPosition::Sidebar)
            ->databaseNotifications(isLazy: false, position: DatabaseNotificationsPosition::Topbar)
            ->plugins([
                GlobalSearchModalPlugin::make(),
            ])
            ->renderHook(
                PanelsRenderHook::PAGE_START,
                fn (): string => view('filament.ssb.page-toolbar')->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_LOGO_BEFORE,
                fn (): string => view('filament.ssb.sidebar-collapse-toggle')->render(),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_AFTER,
                fn (): string => view('filament.ssb.sidebar-account-footer')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Vite::withEntryPoints(['resources/js/ssb-tour.js'])->toHtml(),
            )
            ->navigationGroups([
                NavigationGroup::make('Data Master')
                    ->icon(Heroicon::OutlinedRectangleGroup)
                    ->extraSidebarAttributes(['id' => 'ssb-tour-data-master']),
                NavigationGroup::make('Kegiatan SSB')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->extraSidebarAttributes(['id' => 'ssb-tour-kegiatan-ssb']),
                NavigationGroup::make('Akun & Akses')
                    ->icon(Heroicon::OutlinedKey)
                    ->extraSidebarAttributes(['id' => 'ssb-tour-akun-akses']),
                NavigationGroup::make('Personel')
                    ->icon(Heroicon::OutlinedBriefcase),
                NavigationGroup::make('Siswa')
                    ->icon(Heroicon::OutlinedUserGroup),
                NavigationGroup::make('Latihan')
                    ->icon(Heroicon::OutlinedCalendarDays),
                NavigationGroup::make('Raport & Prestasi')
                    ->icon(Heroicon::OutlinedAcademicCap),
                NavigationGroup::make('Turnamen')
                    ->icon(Heroicon::OutlinedTrophy),
                NavigationGroup::make('Kesehatan')
                    ->icon(Heroicon::OutlinedHeart),
                NavigationGroup::make('Finance')
                    ->icon(Heroicon::OutlinedBanknotes),
                NavigationGroup::make('Marketplace')
                    ->icon(Heroicon::OutlinedShoppingBag),
                NavigationGroup::make('Content Management')
                    ->icon(Heroicon::OutlinedMegaphone),
                NavigationGroup::make('Notifikasi')
                    ->icon(Heroicon::OutlinedBell),
            ])
            ->tenant(Tenant::class, slugAttribute: 'slug')
            ->tenantProfile(TenantProfile::class)
            ->tenantSwitcher(false)
            ->tenantMenu(false)
            ->navigationItems([
                NavigationItem::make('Profil SSB & Pengaturan')
                    ->group('Data Master')
                    ->icon(Heroicon::OutlinedBuildingOffice)
                    ->url(fn (): string => TenantProfile::getUrl())
                    ->visible(fn (): bool => auth()->user()?->hasRole('admin')
                        || auth()->user()?->hasPermission('tenant.profile.view')
                        || auth()->user()?->hasPermission('tenant.profile.update')
                        || auth()->user()?->hasPermission('tenant.settings.view')
                        || auth()->user()?->hasPermission('tenant.settings.update')
                        || auth()->user()?->hasPermission('tenant.attendance_settings.view')
                        || auth()->user()?->hasPermission('tenant.attendance_settings.update')),
            ])
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\\Filament\\App\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->spa()
            ->colors([
                'primary' => Color::Sky,
            ]);
    }
}
