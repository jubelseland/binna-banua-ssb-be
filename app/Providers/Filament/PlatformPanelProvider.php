<?php

namespace App\Providers\Filament;

use App\Filament\Platform\Pages\ApplicationLogs;
use App\Filament\Platform\Pages\BtnMerchantConfirmations;
use App\Filament\Platform\Pages\BtnProviderHistory;
use App\Filament\Platform\Pages\DeploymentModeHistory;
use App\Filament\Platform\Pages\DeploymentModePreflight;
use App\Filament\Platform\Pages\DeploymentModeSettings;
use App\Filament\Platform\Pages\PlatformLogin;
use App\Livewire\SsbDatabaseNotifications;
use CharrafiMed\GlobalSearchModal\GlobalSearchModalPlugin;
use CharrafiMed\GlobalSearchModal\GlobalSearchResult;
use CharrafiMed\GlobalSearchModal\GlobalSearchResults;
use Filament\Enums\DatabaseNotificationsPosition;
use Filament\Enums\GlobalSearchPosition;
use Filament\Enums\UserMenuPosition;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PlatformPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        Vite::usePreloadTagAttributes(static function (?string $source, string $url): array | false {
            $path = parse_url($url, PHP_URL_PATH) ?: $source;

            return is_string($path) && str_ends_with($path, '.css') ? false : [];
        });

        return $panel
            ->id('platform')
            ->path('platform')
            ->authGuard('platform')
            ->login(PlatformLogin::class)
            ->brandName('Akademi Platform')
            ->favicon(secure_asset('images/landing/bb-logo.png'))
            ->font(null, null, null, [])
            ->viteTheme('resources/css/filament/ssb/theme.css')
            ->darkMode(false)
            ->topbar(false)
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('18rem')
            ->collapsedSidebarWidth('4rem')
            ->brandLogo(fn () => view('filament.ssb.logo'))
            ->brandLogoHeight('2.5rem')
            ->globalSearch(position: GlobalSearchPosition::Sidebar)
            ->databaseNotifications(
                livewireComponent: SsbDatabaseNotifications::class,
                isLazy: false,
                position: DatabaseNotificationsPosition::Topbar,
            )
            ->databaseNotificationsPolling('15s')
            ->plugins([
                GlobalSearchModalPlugin::make()
                    ->searchUsing(function (string $query, GlobalSearchResults $results): GlobalSearchResults {
                        $navigationResults = $this->navigationSearchResults($query);

                        if ($navigationResults !== []) {
                            $results->category('Menu Sidebar', $navigationResults);
                        }

                        return $results;
                    }),
            ])
            ->renderHook(
                PanelsRenderHook::PAGE_START,
                fn (): string => view('filament.platform.page-toolbar')->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_LOGO_BEFORE,
                fn (): string => view('filament.ssb.sidebar-collapse-toggle')->render(),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_AFTER,
                fn (): string => $this->sidebarAccountFooterView(),
            )
            ->navigationItems([
                NavigationItem::make('Beranda')
                    ->group('Platform')
                    ->icon(Heroicon::OutlinedHome)
                    ->url(fn (): string => route('filament.platform.pages.dashboard'))
                    ->sort(-2),
            ])
            ->navigationGroups([
                NavigationGroup::make('Platform')->icon(Heroicon::OutlinedRectangleGroup),
                NavigationGroup::make('Pengaturan Platform')->icon(Heroicon::OutlinedCog6Tooth),
                NavigationGroup::make('Log & Monitoring')->icon(Heroicon::OutlinedClipboardDocumentList),
            ])
            ->pages([
                Dashboard::class,
                ApplicationLogs::class,
                DeploymentModeSettings::class,
                BtnMerchantConfirmations::class,
                BtnProviderHistory::class,
                DeploymentModeHistory::class,
                DeploymentModePreflight::class,
            ])
            ->discoverResources(in: app_path('Filament/Platform/Resources'), for: 'App\\Filament\\Platform\\Resources')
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
            ])
            ->tenantSwitcher(false)
            ->tenantMenu(false)
            ->spa();
    }

    /** @return array<GlobalSearchResult> */
    private function navigationSearchResults(string $query): array
    {
        $results = [];
        $search = mb_strtolower(trim($query));

        foreach (filament()->getNavigation() as $group) {
            $this->appendNavigationSearchResults($group->getItems(), $group->getLabel() ?? 'Menu', $search, $results);
        }

        return $results;
    }

    /**
     * @param  array<NavigationItem> | Arrayable<int|string, NavigationItem>  $items
     * @param  array<GlobalSearchResult>  $results
     */
    private function appendNavigationSearchResults(array | Arrayable $items, string $groupName, string $search, array &$results): void
    {
        foreach (is_array($items) ? $items : $items->toArray() as $item) {
            if (! $item instanceof NavigationItem) {
                continue;
            }

            $label = $item->getLabel();
            $url = $item->getUrl();
            $searchableText = mb_strtolower($label . ' ' . $groupName);

            if ($url !== null && $url !== '' && str_contains($searchableText, $search)) {
                $results[] = new GlobalSearchResult(
                    title: $label,
                    url: $url,
                    details: ['Modul' => $groupName],
                );
            }

            $childItems = $item->getChildItems();

            if (filled($childItems)) {
                $this->appendNavigationSearchResults($childItems, $groupName, $search, $results);
            }
        }
    }

    private function sidebarAccountFooterView(): string
    {
        return view('filament.platform.sidebar-account-footer', [
            'user' => auth('platform')->user(),
        ])->render();
    }
}
