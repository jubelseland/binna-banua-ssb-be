<form
    method="post"
    action="{{ filament()->getLogoutUrl() }}"
    class="ssb-sidebar-logout-form"
    x-data="{}"
    x-show="$store.sidebar.isOpen"
    x-cloak
>
    @csrf

    <button type="submit" class="ssb-sidebar-logout" aria-label="Keluar">
        <x-filament::icon
            :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowRightStartOnRectangle"
            class="h-5 w-5"
        />
        <span>Keluar</span>
    </button>
</form>
