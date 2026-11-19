<x-filament-widgets::widget class="fi-wi-module-summary" wire:poll.5s>
    <section class="ssb-student-summary">
        @if ($periodFilterEnabled)
            <div class="mb-4 flex flex-wrap items-end gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="w-full max-w-xs">
                    <label for="summary-period" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Filter periode</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select id="summary-period" wire:model.live="summaryPeriod">
                            <option value="today">Hari ini</option>
                            <option value="this_week">Minggu ini</option>
                            <option value="this_month">Bulan ini</option>
                            <option value="last_four_months">4 bulan ini</option>
                            <option value="this_year">Tahun ini</option>
                            <option value="custom">Rentang tanggal</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                @if ($summaryPeriod === 'custom')
                    <div class="flex flex-wrap items-end gap-3">
                        <label for="summary-date-from" class="min-w-40 text-sm font-medium text-gray-950 dark:text-white">
                            Dari tanggal
                            <x-filament::input.wrapper class="mt-1.5">
                                <input
                                    id="summary-date-from"
                                    type="date"
                                    wire:model.live.debounce.300ms="summaryDateFrom"
                                    max="{{ $summaryDateUntil }}"
                                    class="fi-input"
                                />
                            </x-filament::input.wrapper>
                        </label>
                        <label for="summary-date-until" class="min-w-40 text-sm font-medium text-gray-950 dark:text-white">
                            Sampai tanggal
                            <x-filament::input.wrapper class="mt-1.5">
                                <input
                                    id="summary-date-until"
                                    type="date"
                                    wire:model.live.debounce.300ms="summaryDateUntil"
                                    min="{{ $summaryDateFrom }}"
                                    class="fi-input"
                                />
                            </x-filament::input.wrapper>
                        </label>
                    </div>
                @endif

                <div class="ml-auto flex items-center gap-2 pb-2 text-sm text-gray-500 dark:text-gray-400" aria-live="polite">
                    <x-filament::icon icon="heroicon-o-calendar-days" class="h-4 w-4" />
                    <span>Periode aktif: <strong class="font-semibold text-gray-950 dark:text-white">{{ $activePeriodLabel }}</strong></span>
                </div>
            </div>
        @endif

        <div class="ssb-student-summary__grid">
            @foreach ($cards as $card)
                <article class="ssb-student-summary__card ssb-student-summary__card--{{ $card['tone'] }}">
                    <div class="ssb-student-summary__card-topline">
                        <span class="ssb-student-summary__card-icon" aria-hidden="true">
                            <x-filament::icon :icon="$card['icon']" class="h-5 w-5" />
                        </span>
                        <span class="ssb-student-summary__card-label">{{ $card['label'] }}</span>
                    </div>
                    <p class="ssb-student-summary__card-value">{{ $card['value'] }}</p>
                    <p class="ssb-student-summary__card-description">{{ $card['description'] }}</p>
                    <span class="ssb-student-summary__card-period">Periode: {{ $activePeriodLabel }}</span>
                </article>
            @endforeach
        </div>
    </section>
</x-filament-widgets::widget>
