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
            aria-label="Toggle sidebar"
        >
            <x-filament::icon
                :icon="\Filament\Support\Icons\Heroicon::OutlinedBars3"
                class="h-5 w-5"
            />
        </button>

        <button
            type="button"
            class="ssb-navigation-search"
            x-on:click="openSearch()"
            aria-label="Cari menu atau data"
        >
            <x-filament::icon
                :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass"
                class="ssb-navigation-search__icon"
            />
            <span class="ssb-navigation-search__label">Cari menu atau data...</span>
            <kbd class="ssb-navigation-search__shortcut">Ctrl K</kbd>
        </button>
    </div>

    <div class="ssb-page-toolbar__end">
        <div class="ssb-help-menu" x-data="{ open: false }">
            <button
                type="button"
                class="ssb-toolbar-action"
                x-on:click="open = ! open"
                x-bind:aria-expanded="open"
                aria-controls="ssb-help-popover"
                aria-label="Buka panduan singkat"
            >
                <x-filament::icon
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedQuestionMarkCircle"
                    class="h-5 w-5"
                />
            </button>

            <div
                id="ssb-help-popover"
                class="ssb-help-popover"
                x-cloak
                x-show="open"
                x-on:click.outside="open = false"
                x-on:keydown.escape.window="open = false"
                x-transition.opacity.duration.150ms
            >
                <div class="ssb-help-popover__header">
                    <div>
                        <h2>Panduan singkat</h2>
                        <p>Kelola operasional SSB dari satu tempat.</p>
                    </div>
                    <button
                        type="button"
                        class="ssb-help-popover__close"
                        x-on:click="open = false"
                        aria-label="Tutup panduan"
                    >
                        <x-filament::icon
                            :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark"
                            class="h-4 w-4"
                        />
                    </button>
                </div>

                <ol class="ssb-help-popover__list">
                    <li>
                        <span>1</span>
                        <div>
                            <strong>Kelola data siswa</strong>
                            <p>Perbarui biodata dan kelompok latihan melalui menu Kontrol Akses.</p>
                        </div>
                    </li>
                    <li>
                        <span>2</span>
                        <div>
                            <strong>Pantau kehadiran</strong>
                            <p>Lihat tren kehadiran dan agenda latihan dari dashboard.</p>
                        </div>
                    </li>
                    <li>
                        <span>3</span>
                        <div>
                            <strong>Gunakan pencarian</strong>
                            <p>Tekan <kbd>Ctrl K</kbd> untuk mencari menu atau halaman dengan cepat.</p>
                        </div>
                    </li>
                </ol>
            </div>
        </div>

        @if (filament()->hasDatabaseNotifications())
            <div class="ssb-notification-menu">
                @livewire(filament()->getDatabaseNotificationsLivewireComponent(), [
                    'lazy' => filament()->hasLazyLoadedDatabaseNotifications(),
                ])
            </div>
        @endif
    </div>
</div>
