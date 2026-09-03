<?php

namespace App\Providers\Filament;

use App\Filament\App\Pages\ListTeams;
use App\Filament\App\Pages\ScholarshipStudents;
use App\Filament\App\Pages\TenantProfile;
use App\Filament\Pages\Auth\SsbLogin;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\SetSingleTenant;
use App\Models\User;
use App\Support\SidebarMascot;
use App\Support\UserAvatarStorage;
use CharrafiMed\GlobalSearchModal\GlobalSearchModalPlugin;
use Filament\Enums\DatabaseNotificationsPosition;
use Filament\Enums\GlobalSearchPosition;
use Filament\Enums\UserMenuPosition;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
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
                fn (): string => $this->sidebarAccountFooterView(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Vite::withEntryPoints([
                    'resources/js/ssb-tour.js',
                    'resources/js/ssb-google-map-picker.js',
                ])->toHtml(),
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
            ->tenantSwitcher(false)
            ->tenantMenu(false)
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->pages([
                Dashboard::class,
                TenantProfile::class,
                ListTeams::class,
                ScholarshipStudents::class,
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\\Filament\\App\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetSingleTenant::class,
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
                'primary' => [
                    50 => '#eef2f8',
                    100 => '#d4deec',
                    200 => '#a9bdd9',
                    300 => '#6e8fb8',
                    400 => '#3d6491',
                    500 => '#002454',
                    600 => '#001d45',
                    700 => '#001636',
                    800 => '#000f26',
                    900 => '#000a1a',
                    950 => '#000510',
                ],
            ]);
    }

    private function sidebarAccountFooterView(): string
    {
        $authenticated = auth()->user();
        $user = $authenticated instanceof User ? $authenticated : null;

        $nameParts = preg_split('/\s+/', trim((string) $user?->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = collect($nameParts)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');

        return view('filament.ssb.sidebar-account-footer', [
            'user' => $user,
            'roleName' => $user instanceof User ? $user->roles()->value('roles.name') : null,
            'mascotUrl' => SidebarMascot::randomUrl(),
            'avatarUrl' => $user instanceof User ? UserAvatarStorage::url($user->avatar_path) : null,
            'initials' => $initials,
        ])->render();
    }
}
