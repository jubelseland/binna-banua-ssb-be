<div
    class="ssb-page-toolbar"
    x-data="{
        openSearch() {
            window.dispatchEvent(new CustomEvent('open-global-search-modal', {
                detail: { id: 'global-search-modal::plugin' },
                bubbles: true,
            }));
        },
    }"
    x-on:keydown.window="
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            openSearch();
        }
    "
    x-on:keydown.escape.window="if (window.matchMedia('(max-width: 1023px)').matches) { $store.sidebar.close() }"
>
    <div class="ssb-page-toolbar__start">
        <button
            type="button"
            class="ssb-page-toolbar__toggle"
            x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()"
            x-bind:aria-expanded="$store.sidebar.isOpen"
            aria-controls="fi-main-sidebar"
            aria-label="Tampilkan atau sembunyikan menu"
        >
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedBars3" class="h-5 w-5" />
        </button>

        <button type="button" class="ssb-navigation-search" x-on:click="openSearch()" aria-label="Cari menu platform">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="ssb-navigation-search__icon" />
            <span class="ssb-navigation-search__label">Cari menu platform...</span>
            <kbd class="ssb-navigation-search__shortcut">Ctrl K</kbd>
        </button>
    </div>

    <div class="ssb-page-toolbar__end">
        @if (filament()->hasDatabaseNotifications())
            <div class="ssb-notification-menu">
                @livewire(filament()->getDatabaseNotificationsLivewireComponent(), [
                    'lazy' => filament()->hasLazyLoadedDatabaseNotifications(),
                ])
            </div>
        @endif
    </div>
</div>
