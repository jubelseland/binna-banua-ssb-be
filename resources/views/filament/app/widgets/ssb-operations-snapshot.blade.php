<x-filament-widgets::widget class="fi-wi-operations-snapshot">
    <div class="ssb-operations-snapshot">
        <div class="ssb-operations-snapshot__header">
            <div class="ssb-operations-snapshot__heading">
                <span class="ssb-operations-snapshot__heading-icon">
                    <x-filament::icon
                        :icon="\Filament\Support\Icons\Heroicon::OutlinedClipboardDocumentCheck"
                        class="h-5 w-5"
                    />
                </span>
                <div>
                    <h2>Ringkasan Operasional</h2>
                    <p>Agenda, aktivitas, dan hal penting yang perlu diperhatikan pengelola SSB.</p>
                </div>
            </div>

            <span class="ssb-operations-snapshot__demo-badge">
                <span class="h-1.5 w-1.5 rounded-full bg-primary-500"></span>
                Data aktual database
            </span>
        </div>

        <div class="ssb-operations-snapshot__metrics">
            @foreach ($metrics as $metric)
                @php
                    $metricColor = match ($metric['color']) {
                        'success' => 'text-success-600 dark:text-success-400',
                        'warning' => 'text-warning-600 dark:text-warning-400',
                        default => 'text-info-600 dark:text-info-400',
                    };
                @endphp
                <div class="ssb-operations-snapshot__metric">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $metric['label'] }}</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $metric['value'] }}</p>
                    <p class="mt-1 text-xs {{ $metricColor }}">{{ $metric['description'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="ssb-operations-snapshot__panels">
            <section class="ssb-operations-snapshot__panel">
                <div class="ssb-operations-snapshot__panel-header">
                    <div>
                        <h3>Agenda latihan hari ini</h3>
                        <p>Jadwal yang tersimpan untuk hari ini</p>
                    </div>
                    <span class="ssb-operations-snapshot__date">{{ $scheduleDate }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="ssb-operations-snapshot__table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Kelompok</th>
                                <th>Pelatih</th>
                                <th>Lapangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($schedule as $item)
                                    <tr>
                                        <td class="ssb-operations-snapshot__table-time">{{ $item['time'] }}</td>
                                        <td class="ssb-operations-snapshot__table-primary">{{ $item['group'] }}</td>
                                        <td>{{ $item['coach'] }}</td>
                                        <td>{{ $item['field'] }}</td>
                                    </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-sm text-gray-500 dark:text-gray-400">Belum ada jadwal latihan hari ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="ssb-operations-snapshot__panel">
                <div class="ssb-operations-snapshot__panel-header">
                    <div>
                        <h3>Aktivitas terbaru</h3>
                        <p>Perubahan terbaru dari modul SSB</p>
                    </div>
                    <span class="ssb-operations-snapshot__activity-count">{{ count($activities) }}</span>
                </div>
                <div class="ssb-operations-snapshot__activity-list">
                    @forelse ($activities as $activity)
                        @php
                            $dotColor = match ($activity['color']) {
                                'success' => 'bg-success-500',
                                'info' => 'bg-info-500',
                                'primary' => 'bg-primary-500',
                                default => 'bg-warning-500',
                            };
                        @endphp
                            <div class="ssb-operations-snapshot__activity">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $dotColor }}"></span>
                                <div class="ssb-operations-snapshot__activity-copy">
                                    <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $activity['title'] }}</p>
                                    <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">{{ $activity['detail'] }}</p>
                                </div>
                                <span class="ssb-operations-snapshot__activity-time">{{ $activity['time'] }}</span>
                            </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada aktivitas terbaru.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-filament-widgets::widget>
