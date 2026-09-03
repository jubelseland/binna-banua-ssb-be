<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid gap-4 md:grid-cols-2">
            <label class="fi-fo-field-wrp">
                <span class="fi-fo-field-wrp-label">Tim</span>
                <select wire:model.live="squadId" class="fi-select-input block w-full rounded-lg border-gray-300">
                    <option value="">Pilih tim</option>
                    @foreach ($this->squads() as $squad)
                        <option value="{{ $squad->getKey() }}">{{ $squad->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="fi-fo-field-wrp">
                <span class="fi-fo-field-wrp-label">Periode akademik</span>
                <select wire:model.live="trainingPeriodId" class="fi-select-input block w-full rounded-lg border-gray-300">
                    <option value="">Pilih periode akademik</option>
                    @foreach ($this->trainingPeriods() as $period)
                        <option value="{{ $period->getKey() }}">{{ $period->name }} ({{ $period->start_date->format('d/m/Y') }} - {{ $period->end_date->format('d/m/Y') }})</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div>
            <h2 class="text-base font-semibold text-gray-950">Matriks jadwal mingguan</h2>
            <p class="mt-1 text-sm text-gray-500">Pilih tim dan periode akademik, lalu klik hari untuk menambahkan jadwal.</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
            @foreach (\App\Filament\App\Resources\Schedules\ScheduleResource::dayOptions() as $day => $label)
                <button
                    type="button"
                    wire:click="chooseDay({{ $day }})"
                    @disabled(blank($squadId) || blank($trainingPeriodId))
                    class="rounded-xl border border-gray-200 bg-white p-5 text-left shadow-sm transition hover:border-primary-500 hover:ring-2 hover:ring-primary-100 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span class="text-sm font-semibold text-gray-950">{{ $label }}</span>
                    <span class="mt-3 block text-xs text-gray-500">Klik untuk tambah jadwal</span>
                </button>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
