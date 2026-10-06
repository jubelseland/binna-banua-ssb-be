<?php

use App\Exports\PlayerReportExport;
use App\Filament\App\Resources\PlayerReports\Pages\ManagePlayerReports;
use App\Filament\App\Resources\PlayerReports\PlayerReportResource;
use App\Models\AgeClass;
use App\Models\PlayerReport;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentAttendanceEntry;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\TrainingSession;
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
    $ageClass = AgeClass::factory()->create(['tenant_id' => $this->tenant->id]);
    $squad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age_class_id' => $ageClass->id,
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(ManagePlayerReports::class)
        ->assertTableFilterExists('training_period_id')
        ->assertTableFilterExists('attendance_band')
        ->set('tableFilters', [
            'training_period_id' => ['value' => $period->id],
            'age_class_id' => ['value' => $ageClass->id],
            'squad_id' => ['value' => $squad->id],
            'report_status' => ['value' => 'uploaded'],
            'attendance_band' => ['value' => 'green'],
        ]);

    expect($component->instance()->getTable()->getFiltersFormColumns())
        ->toBe(['default' => 1, 'sm' => 2, 'lg' => 3, 'xl' => 5]);

    $getExportFilters = new ReflectionMethod(ManagePlayerReports::class, 'getExportFilters');
    $getExportFilters->setAccessible(true);

    $this->get('/app/player-reports')
        ->assertOk()
        ->assertSee('Export Excel');

    expect($getExportFilters->invoke($component->instance()))
        ->toBe([
            'training_period_id' => ['value' => $period->id],
            'age_class_id' => ['value' => $ageClass->id],
            'squad_id' => ['value' => $squad->id],
            'report_status' => ['value' => 'uploaded'],
            'attendance_band' => ['value' => 'green'],
        ]);
});

test('attendance percentage bands include their exact boundary values', function (): void {
    expect(PlayerReportResource::attendanceBandMatches(75.0, 'green'))->toBeTrue()
        ->and(PlayerReportResource::attendanceBandMatches(74.9, 'green'))->toBeFalse()
        ->and(PlayerReportResource::attendanceBandMatches(50.0, 'yellow'))->toBeTrue()
        ->and(PlayerReportResource::attendanceBandMatches(74.9, 'yellow'))->toBeTrue()
        ->and(PlayerReportResource::attendanceBandMatches(49.9, 'yellow'))->toBeFalse()
        ->and(PlayerReportResource::attendanceBandMatches(49.9, 'red'))->toBeTrue()
        ->and(PlayerReportResource::attendanceBandMatches(50.0, 'red'))->toBeFalse();
});

test('attendance percentage filter narrows the rapor roster and Excel export', function (): void {
    $period = TrainingPeriod::factory()->create([
        'tenant_id' => $this->tenant->id,
        'start_date' => '2031-01-01',
        'end_date' => '2031-04-30',
    ]);
    $ageClass = AgeClass::factory()->create(['tenant_id' => $this->tenant->id]);
    $squad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age_class_id' => $ageClass->id,
    ]);
    $redStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Siswa Absensi Merah']);
    $greenStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Siswa Absensi Hijau']);

    foreach ([$redStudent, $greenStudent] as $student) {
        StudentSquadMembership::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $student->id,
            'squad_id' => $squad->id,
            'starts_at' => '2031-01-01',
            'ends_at' => '2031-04-30',
        ]);
    }

    $session = TrainingSession::factory()->create([
        'tenant_id' => $this->tenant->id,
        'training_period_id' => $period->id,
        'squad_id' => $squad->id,
        'session_date' => '2031-01-13',
        'status' => TrainingSession::STATUS_COMPLETED,
    ]);
    StudentAttendanceEntry::factory()->create([
        'tenant_id' => $this->tenant->id,
        'training_session_id' => $session->id,
        'student_id' => $greenStudent->id,
        'status' => 'hadir',
        'recorded_by' => $this->admin->id,
    ]);

    foreach ([$redStudent, $greenStudent] as $student) {
        PlayerReport::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $student->id,
            'training_period_id' => $period->id,
            'uploaded_by' => $this->admin->id,
        ]);
    }

    $filters = [
        'training_period_id' => ['value' => $period->id],
        'age_class_id' => ['value' => $ageClass->id],
        'squad_id' => ['value' => $squad->id],
        'attendance_band' => ['value' => 'red'],
    ];

    Livewire::actingAs($this->admin)
        ->test(ManagePlayerReports::class)
        ->assertTableFilterExists('attendance_band')
        ->set('tableFilters', $filters)
        ->assertCanSeeTableRecords([$redStudent])
        ->assertCanNotSeeTableRecords([$greenStudent]);

    Excel::fake();

    $this->get(route('player-reports.export', ['filters' => $filters]))->assertOk();

    Excel::assertDownloaded('data-rapor.xlsx', function (PlayerReportExport $export): bool {
        $rows = $export->collection();

        return $rows->count() === 1 && $rows->first()[0] === 'Siswa Absensi Merah';
    });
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
