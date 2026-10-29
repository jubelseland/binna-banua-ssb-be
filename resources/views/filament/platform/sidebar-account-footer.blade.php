<div class="ssb-sidebar-user-card" x-data="{}" x-show="$store.sidebar.isOpen" x-cloak>
    <div class="ssb-sidebar-user-card__surface">
        <span class="ssb-sidebar-user-card__badge">Platform</span>

        <div class="ssb-sidebar-user-card__profile">
            <div class="ssb-sidebar-user-card__avatar" aria-hidden="true">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUserCircle" class="h-6 w-6" />
            </div>

            <div class="ssb-sidebar-user-card__meta">
                <p class="ssb-sidebar-user-card__name">{{ $user?->name ?? $user?->email }}</p>
                <p class="ssb-sidebar-user-card__sub">{{ $user?->email }}</p>
            </div>
        </div>

        <form method="post" action="{{ filament()->getLogoutUrl() }}" class="ssb-sidebar-logout-form">
            @csrf
            <button type="submit" class="ssb-sidebar-logout" aria-label="Keluar">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowRightStartOnRectangle" class="h-5 w-5" />
                <span>Keluar</span>
            </button>
        </form>
    </div>
</div>
