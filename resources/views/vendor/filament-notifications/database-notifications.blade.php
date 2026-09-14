@php
    use Filament\Support\Enums\Alignment;
    use Filament\Support\View\ComponentAttributeBag as FilamentComponentAttributeBag;
    use Filament\Support\View\Components\BadgeComponent;

    $notifications = $this->getNotifications();
    $unreadNotificationsCount = $this->getUnreadNotificationsCount();
    $hasNotifications = $notifications->count();
    $isPaginated = $notifications instanceof \Illuminate\Contracts\Pagination\Paginator && $notifications->hasPages();
    $pollingInterval = $this->getPollingInterval();
@endphp

<div class="fi-no-database">
    <x-filament::modal
        :alignment="$hasNotifications ? null : Alignment::Center"
        aria-labelledby="database-notifications.heading"
        close-button
        :description="$hasNotifications ? null : __('filament-notifications::database.modal.empty.description')"
        :extra-modal-window-attribute-bag="
            new \Filament\Support\View\ComponentAttributeBag([
                'autofocus' => true,
                'tabindex' => '-1',
            ])
        "
        :heading="$hasNotifications ? null : __('filament-notifications::database.modal.empty.heading')"
        :icon="$hasNotifications ? null : \Filament\Support\Icons\Heroicon::OutlinedBellSlash"
        :icon-alias="
            $hasNotifications
            ? null
            : \Filament\Notifications\View\NotificationsIconAlias::DATABASE_MODAL_EMPTY_STATE
        "
        :icon-color="$hasNotifications ? null : 'gray'"
        id="database-notifications"
        slide-over
        :sticky-header="$hasNotifications"
        teleport="body"
        width="md"
        class="fi-no-database"
        :attributes="
            new FilamentComponentAttributeBag([
                'wire:poll.' . $pollingInterval => $pollingInterval ? '' : false,
            ])
        "
    >
        @if ($trigger = $this->getTrigger())
            <x-slot name="trigger">
                {{ $trigger->with(['unreadNotificationsCount' => $unreadNotificationsCount]) }}
            </x-slot>
        @endif

        @if ($hasNotifications)
            <x-slot name="header">
                <div class="ssb-notification-header">
                    <div class="ssb-notification-header__start">
                        <h3
                            id="database-notifications.heading"
                            class="fi-modal-heading"
                        >
                            <span class="ssb-notification-header__label">
                                {{ __('filament-notifications::database.modal.heading') }}
                            </span>

                            @if ($unreadNotificationsCount)
                                <span
                                    {{
                                        (new FilamentComponentAttributeBag)->color(BadgeComponent::class, 'gray')->class([
                                            'fi-badge fi-size-xs',
                                        ])
                                    }}
                                >
                                    {{ $unreadNotificationsCount }}
                                </span>
                            @endif
                        </h3>

                        @if ($this->clearNotificationsAction?->isVisible())
                            <button
                                type="button"
                                wire:click="clearNotifications"
                                wire:confirm="Hapus semua notifikasi?"
                                wire:loading.attr="disabled"
                                aria-label="Hapus semua notifikasi"
                                title="Hapus semua"
                                class="ssb-notification-header__delete"
                            >
                                <x-filament::icon icon="heroicon-o-trash" class="h-3.5 w-3.5" />
                            </button>
                        @endif
                    </div>

                    @if ($unreadNotificationsCount && $this->markAllNotificationsAsReadAction?->isVisible())
                        <button
                            type="button"
                            wire:click="markAllNotificationsAsRead"
                            wire:loading.attr="disabled"
                            class="ssb-notification-header__read-all"
                        >
                            Tandai semua dibaca
                        </button>
                    @endif
                </div>
            </x-slot>

            <div
                aria-label="{{ __('filament-notifications::database.modal.heading') }}"
                role="list"
                class="fi-no-notifications"
            >
                @foreach ($notifications as $notification)
                    <div
                        role="listitem"
                        wire:key="{{ $notification->getKey() }}.database-notifications.row"
                        class="ssb-db-notification-row"
                    >
                        @if ($notification->unread())
                            <span class="fi-sr-only">
                                {{ __('filament-notifications::database.modal.unread_label') }}
                            </span>
                        @endif

                        @if ($notification instanceof \App\Models\Notification)
                            <div
                                role="button"
                                tabindex="0"
                                wire:click="openNotification('{{ $notification->getKey() }}')"
                                x-on:keydown.enter="$wire.openNotification('{{ $notification->getKey() }}')"
                                x-on:keydown.space.prevent="$wire.openNotification('{{ $notification->getKey() }}')"
                                class="ssb-db-notification-content ssb-db-notification-link"
                                aria-label="Buka notifikasi {{ $notification->title_id }}"
                            >
                                {{ $this->getNotification($notification)->inline() }}
                            </div>
                        @else
                            <div class="ssb-db-notification-content">
                                {{ $this->getNotification($notification)->inline() }}
                            </div>
                        @endif

                        <div class="ssb-db-notification-actions">
                            @if ($notification->unread())
                                <button
                                    type="button"
                                    wire:click="markNotificationAsRead('{{ $notification->getKey() }}')"
                                    aria-label="Tandai dibaca"
                                    title="Tandai dibaca"
                                    class="ssb-db-notification-action ssb-db-notification-action--read"
                                >
                                    <x-filament::icon icon="heroicon-o-check" class="h-4 w-4" />
                                </button>
                            @else
                                <span
                                    aria-label="Sudah dibaca"
                                    title="Sudah dibaca"
                                    class="ssb-db-notification-action ssb-db-notification-action--read is-complete"
                                >
                                    <x-filament::icon icon="heroicon-o-check" class="h-4 w-4" />
                                </span>
                            @endif

                            <button
                                type="button"
                                wire:click="removeNotification('{{ $notification->getKey() }}')"
                                aria-label="Hapus notifikasi"
                                title="Hapus notifikasi"
                                class="ssb-db-notification-action ssb-db-notification-action--delete"
                            >
                                <x-filament::icon icon="heroicon-o-trash" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($broadcastChannel = $this->getBroadcastChannel())
                @script
                    <script>
                        window.addEventListener('EchoLoaded', () => {
                            window.Echo.private(@js($broadcastChannel)).listen(
                                '.database-notifications.sent',
                                () => {
                                    setTimeout(
                                        () => $wire.call('$refresh'),
                                        500,
                                    )
                                },
                            )
                        })

                        if (window.Echo) {
                            window.dispatchEvent(new CustomEvent('EchoLoaded'))
                        }
                    </script>
                @endscript
            @endif

            @if ($isPaginated)
                <x-slot name="footer">
                    <x-filament::pagination :paginator="$notifications" />
                </x-slot>
            @endif
        @endif
    </x-filament::modal>

    @if ($selectedNotification = $this->getSelectedNotification())
        @php
            $notificationDetails = $this->getNotificationDetails($selectedNotification);
        @endphp
        <div
            class="ssb-notification-detail"
            role="dialog"
            aria-modal="true"
            aria-labelledby="ssb-notification-detail-title"
        >
            <button
                type="button"
                class="ssb-notification-detail__backdrop"
                wire:click="closeNotificationDetails"
                aria-label="Tutup detail notifikasi"
            ></button>

            <section class="ssb-notification-detail__panel">
                <div class="ssb-notification-detail__header">
                    <div>
                        <p class="ssb-notification-detail__eyebrow">Detail notifikasi</p>
                        <h2 id="ssb-notification-detail-title">{{ $selectedNotification->title_id }}</h2>
                    </div>

                    <button
                        type="button"
                        class="ssb-notification-detail__close"
                        wire:click="closeNotificationDetails"
                        aria-label="Tutup detail notifikasi"
                    >
                        <x-filament::icon icon="heroicon-o-x-mark" class="h-5 w-5" />
                    </button>
                </div>

                <time class="ssb-notification-detail__date">
                    {{ $selectedNotification->created_at?->translatedFormat('d F Y, H:i') }}
                </time>

                <dl class="ssb-notification-detail__meta">
                    <div>
                        <dt>Modul</dt>
                        <dd>{{ $notificationDetails['module'] }}</dd>
                    </div>
                    <div>
                        <dt>Peristiwa</dt>
                        <dd>{{ $notificationDetails['event'] }}</dd>
                    </div>
                    <div>
                        <dt>Status</dt>
                        <dd>
                            <span class="ssb-notification-detail__status is-{{ $notificationDetails['statusColor'] }}">
                                {{ $notificationDetails['status'] }}
                            </span>
                        </dd>
                    </div>
                </dl>

                <p class="ssb-notification-detail__message">
                    {{ $selectedNotification->message_id }}
                </p>

                @if ($notificationDetails['reference'])
                    <p class="ssb-notification-detail__reference">
                        {{ $notificationDetails['reference'] }}
                    </p>
                @endif

                <div class="ssb-notification-detail__footer">
                    @if ($notificationDetails['url'])
                        <a
                            href="{{ $notificationDetails['url'] }}"
                            class="fi-btn fi-btn-size-md fi-color-primary"
                            wire:navigate
                        >
                            Buka data terkait
                        </a>
                    @endif
                    <button
                        type="button"
                        class="fi-btn fi-btn-size-md fi-color-gray"
                        wire:click="closeNotificationDetails"
                    >
                        Tutup
                    </button>
                </div>
            </section>
        </div>
    @endif
</div>
