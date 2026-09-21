<?php

use App\Exports\ScheduleExport;
use App\Filament\App\Resources\Schedules\Pages\ManageSchedules;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\TrainingScheduleTemplate;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('jadwal provides filters and an export action', function (): void {
    $component = Livewire::actingAs($this->admin)
        ->test(ManageSchedules::class)
        ->assertActionExists('exportSchedules')
        ->assertTableFilterExists('squad_id')
        ->assertTableFilterExists('day_of_week')
        ->assertTableFilterExists('is_active');

    expect($component->instance()->getTable()->getColumn('is_active'))->not->toBeNull();
});

test('jadwal export applies the selected filters', function (): void {
    $period = TrainingPeriod::factory()->active()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Periode Export Jadwal',
    ]);
    $includedSquad = Squad::factory()->create(['tenant_id' => $this->tenant->id]);
    $excludedSquad = Squad::factory()->create(['tenant_id' => $this->tenant->id]);
    $included = TrainingScheduleTemplate::factory()->create([
        'tenant_id' => $this->tenant->id,
        'training_period_id' => $period->id,
        'squad_id' => $includedSquad->id,
        'day_of_week' => 2,
        'is_active' => true,
    ]);
    TrainingScheduleTemplate::factory()->create([
        'tenant_id' => $this->tenant->id,
        'training_period_id' => $period->id,
        'squad_id' => $excludedSquad->id,
        'day_of_week' => 3,
        'is_active' => false,
    ]);

    Excel::fake();

    $this->get(route('schedules.export', [
        'filters' => [
            'squad_id' => ['value' => $includedSquad->id],
            'day_of_week' => ['value' => 2],
            'is_active' => ['value' => '1'],
        ],
    ]))->assertOk();

    Excel::assertDownloaded('data-jadwal.xlsx', function (ScheduleExport $export) use ($included): bool {
        $rows = $export->collection();

        return $rows->count() === 1
            && $rows->first()[1] === $included->squad->name
            && $rows->first()[3] === 'Selasa'
            && $rows->first()[8] === 'Aktif';
    });
});
