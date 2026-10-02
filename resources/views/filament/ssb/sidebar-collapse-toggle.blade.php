<button
    type="button"
    class="ssb-sidebar-collapse-toggle"
    x-data="{}"
    x-init="if (window.matchMedia('(min-width: 1024px)').matches) { $store.sidebar.open() }"
    x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()"
    aria-controls="fi-main-sidebar"
    x-bind:aria-expanded="$store.sidebar.isOpen"
    aria-label="Toggle sidebar"
>
    <x-filament::icon
        :icon="\Filament\Support\Icons\Heroicon::OutlinedChevronLeft"
        x-show="$store.sidebar.isOpen"
        class="h-5 w-5"
    />
    <img
        src="/images/landing/bb-logo.png"
        alt="Buka sidebar"
        width="48"
        height="48"
        x-show="! $store.sidebar.isOpen"
        class="ssb-sidebar-collapse-toggle__logo"
        loading="lazy"
        decoding="async"
    />
</button>
