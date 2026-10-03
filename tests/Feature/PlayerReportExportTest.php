<?php

use App\Exports\PlayerReportExport;
use App\Filament\App\Resources\PlayerReports\Pages\ManagePlayerReports;
use App\Models\PlayerReport;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Collection;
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

test('data rapor provides an export action that carries the selected period filter', function (): void {
    $period = TrainingPeriod::factory()->create(['tenant_id' => $this->tenant->id]);

    $component = Livewire::actingAs($this->admin)
        ->test(ManagePlayerReports::class)
        ->assertTableFilterExists('training_period_id')
        ->set('tableFilters', [
            'training_period_id' => ['value' => $period->id],
        ]);

    $getExportFilters = new ReflectionMethod(ManagePlayerReports::class, 'getExportFilters');
    $getExportFilters->setAccessible(true);

    $this->get('/app/player-reports')
        ->assertOk()
        ->assertSee('Export Excel');

    expect($getExportFilters->invoke($component->instance()))
        ->toBe(['training_period_id' => ['value' => $period->id]]);
});

test('data rapor export applies the selected academic period', function (): void {
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $selectedPeriod = TrainingPeriod::factory()->create(['tenant_id' => $this->tenant->id]);
    $otherPeriod = TrainingPeriod::factory()->create(['tenant_id' => $this->tenant->id]);
    $selectedReport = PlayerReport::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'training_period_id' => $selectedPeriod->id,
        'uploaded_by' => $this->admin->id,
    ]);
    PlayerReport::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'training_period_id' => $otherPeriod->id,
        'uploaded_by' => $this->admin->id,
    ]);

    Excel::fake();

    $this->get(route('player-reports.export', [
        'filters' => [
            'training_period_id' => ['value' => $selectedPeriod->id],
        ],
    ]))->assertOk();

    Excel::assertDownloaded('data-rapor.xlsx', function (PlayerReportExport $export) use ($selectedReport): bool {
        $rows = $export->collection();

        return $rows instanceof Collection
            && $rows->count() === 1
            && $export->headings() === ['Nama siswa', 'Periode rapor', 'Nama file', 'Tipe file', 'Ukuran file (byte)', 'Tanggal upload']
            && count($rows->first()) === 6
            && $rows->first()[0] === $selectedReport->student->name;
    });
});

test('data rapor dapat dihapus secara bulk dari tabel', function (): void {
    $period = TrainingPeriod::factory()->create(['tenant_id' => $this->tenant->id]);
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id]);
    $students = collect([
        Student::factory()->create(['tenant_id' => $this->tenant->id]),
        Student::factory()->create(['tenant_id' => $this->tenant->id]),
    ]);
    $students->each(function (Student $student) use ($squad): void {
        StudentSquadMembership::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $student->id,
            'squad_id' => $squad->id,
            'starts_at' => now()->startOfYear()->toDateString(),
            'ends_at' => now()->startOfYear()->addMonthsNoOverflow(4)->subDay()->toDateString(),
        ]);
    });
    $reportAttributes = [
        'tenant_id' => $this->tenant->id,
        'uploaded_by' => $this->admin->id,
    ];
    $reports = $students->map(fn (Student $student): PlayerReport => PlayerReport::factory()->create([
        ...$reportAttributes,
        'student_id' => $student->id,
        'training_period_id' => $period->id,
    ]));

    Livewire::actingAs($this->admin)
        ->test(ManagePlayerReports::class)
        ->set('tableFilters', [
            'training_period_id' => ['value' => $period->id],
        ])
        ->assertTableBulkActionExists('deleteReports')
        ->callTableBulkAction('deleteReports', $students)
        ->assertNotified('Menghapus 2 dari 2 rapor');

    expect(PlayerReport::query()->whereKey($reports->pluck('id'))->exists())->toBeFalse();
});
