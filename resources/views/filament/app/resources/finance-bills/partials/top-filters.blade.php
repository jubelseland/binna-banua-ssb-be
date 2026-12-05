<div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
            <x-filament::icon icon="heroicon-o-funnel" class="h-4 w-4 text-gray-500 dark:text-gray-400" />
            <span>Filter</span>
        </div>

        <div class="flex flex-wrap items-center gap-4 text-sm">
            <div class="flex items-center gap-2 text-gray-500 dark:text-gray-400" aria-live="polite">
                <x-filament::icon icon="heroicon-o-calendar-days" class="h-4 w-4" />
                <span>Periode aktif: <strong class="font-semibold text-gray-950 dark:text-white">{{ $this->getActivePeriodLabel() }}</strong></span>
            </div>

            @if ($this->hasActiveCustomFilters())
                <button
                    type="button"
                    wire:click="resetFinanceBillFilters"
                    class="text-sm font-medium text-danger-600 hover:underline dark:text-danger-400"
                >
                    Atur ulang filter
                </button>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label for="finance-bill-period" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Filter periode</label>
            <x-filament::input.wrapper>
                <x-filament::input.select id="finance-bill-period" wire:model.live="tableFilters.summary_period.value">
                    @foreach ($this->getFilterPeriodOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>

        <div>
            <label for="finance-bill-status" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Status tagihan</label>
            <x-filament::input.wrapper>
                <x-filament::input.select id="finance-bill-status" wire:model.live="tableFilters.status.value">
                    <option value="">Semua</option>
                    @foreach ($this->getStatusFilterOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>

        <div>
            <label for="finance-bill-type" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Jenis tagihan</label>
            <x-filament::input.wrapper>
                <x-filament::input.select id="finance-bill-type" wire:model.live="tableFilters.bill_type_id.value">
                    <option value="">Semua</option>
                    @foreach ($this->getBillTypeFilterOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>

        <div>
            <label for="finance-bill-age-class" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Kelompok usia saat ini</label>
            <x-filament::input.wrapper>
                <x-filament::input.select id="finance-bill-age-class" wire:model.live="tableFilters.age_class_id.value">
                    <option value="">Semua</option>
                    @foreach ($this->getAgeClassFilterOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>

        <div>
            <label for="finance-bill-squad" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Tim siswa saat ini</label>
            <x-filament::input.wrapper>
                <x-filament::input.select id="finance-bill-squad" wire:model.live="tableFilters.squad_id.value">
                    <option value="">Semua</option>
                    @foreach ($this->getSquadFilterOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="finance-bill-due-from" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Jatuh tempo dari</label>
            <x-filament::input.wrapper>
                <input
                    id="finance-bill-due-from"
                    type="date"
                    wire:model.live.debounce.300ms="tableFilters.due_date_range.date_from"
                    class="fi-input"
                />
            </x-filament::input.wrapper>
        </div>

        <div>
            <label for="finance-bill-due-until" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Jatuh tempo sampai</label>
            <x-filament::input.wrapper>
                <input
                    id="finance-bill-due-until"
                    type="date"
                    wire:model.live.debounce.300ms="tableFilters.due_date_range.date_until"
                    class="fi-input"
                />
            </x-filament::input.wrapper>
        </div>

        <div>
            <label for="finance-bill-issued-from" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Tanggal terbit dari</label>
            <x-filament::input.wrapper>
                <input
                    id="finance-bill-issued-from"
                    type="date"
                    wire:model.live.debounce.300ms="tableFilters.issued_date_range.date_from"
                    class="fi-input"
                />
            </x-filament::input.wrapper>
        </div>

        <div>
            <label for="finance-bill-issued-until" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Tanggal terbit sampai</label>
            <x-filament::input.wrapper>
                <input
                    id="finance-bill-issued-until"
                    type="date"
                    wire:model.live.debounce.300ms="tableFilters.issued_date_range.date_until"
                    class="fi-input"
                />
            </x-filament::input.wrapper>
        </div>
    </div>
</div>
