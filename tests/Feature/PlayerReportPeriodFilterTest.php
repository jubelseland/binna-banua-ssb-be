<?php

use App\Filament\App\Resources\PlayerReports\Pages\ManagePlayerReports;
use App\Filament\App\Resources\PlayerReports\PlayerReportResource;
use App\Models\AgeClass;
use App\Models\PlayerReport;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Tables\Enums\FiltersLayout;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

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

test('data rapor menampilkan roster siswa sesuai periode akademik yang dipilih', function (): void {
    $selectedStudent = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Siswa Periode Terpilih',
    ]);
    $otherStudent = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Siswa Periode Lain',
    ]);
    $selectedPeriod = TrainingPeriod::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Periode Januari - April 2030',
        'start_date' => '2030-01-01',
        'end_date' => '2030-04-30',
    ]);
    $otherPeriod = TrainingPeriod::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Periode Mei - Agustus 2030',
        'start_date' => '2030-05-01',
        'end_date' => '2030-08-31',
    ]);
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $selectedStudent->id,
        'squad_id' => $squad->id,
        'starts_at' => '2030-01-01',
        'ends_at' => '2030-04-30',
    ]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $otherStudent->id,
        'squad_id' => $squad->id,
        'starts_at' => '2030-05-01',
        'ends_at' => '2030-08-31',
    ]);
    $selectedReport = PlayerReport::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $selectedStudent->id,
        'training_period_id' => $selectedPeriod->id,
        'uploaded_by' => $this->admin->id,
    ]);
    $otherReport = PlayerReport::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $otherStudent->id,
        'training_period_id' => $otherPeriod->id,
        'uploaded_by' => $this->admin->id,
    ]);

    Livewire::actingAs($this->admin)
        ->test(ManagePlayerReports::class)
        ->set('tableFilters', [
            'training_period_id' => ['value' => $selectedPeriod->id],
        ])
        ->assertCanSeeTableRecords([$selectedStudent])
        ->assertCanNotSeeTableRecords([$otherStudent]);

    expect($selectedReport->student_id)->toBe($selectedStudent->id)
        ->and($otherReport->student_id)->toBe($otherStudent->id);
});

test('data rapor period filter is hidden in the standard filter dropdown', function (): void {
    $component = Livewire::actingAs($this->admin)
        ->test(ManagePlayerReports::class)
        ->assertTableFilterExists('training_period_id');

    expect($component->instance()->getTable()->getFiltersLayout())
        ->toBe(FiltersLayout::Dropdown);
});

test('upload rapor form uses the active period instead of a period dropdown', function (): void {
    $activePeriod = TrainingPeriod::query()
        ->where('tenant_id', $this->tenant->id)
        ->active()
        ->first() ?? TrainingPeriod::factory()->active()->create([
            'tenant_id' => $this->tenant->id,
        ]);
    $componentNames = array_map(
        static fn (object $component): string => $component->getName(),
        PlayerReportResource::uploadFormComponents(),
    );

    expect($componentNames)
        ->toContain('student_id', 'active_period', 'file_path')
        ->not->toContain('training_period_id')
        ->and(PlayerReportResource::activeTrainingPeriod()?->is($activePeriod))->toBeTrue();
});

test('data rapor eager loads every relationship used by the table', function (): void {
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $period = TrainingPeriod::factory()->create(['tenant_id' => $this->tenant->id]);
    $report = PlayerReport::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'training_period_id' => $period->id,
        'uploaded_by' => $this->admin->id,
    ]);

    $record = PlayerReportResource::getEloquentQuery()
        ->whereKey($report->getKey())
        ->firstOrFail();

    expect($record->relationLoaded('trainingPeriod'))->toBeTrue()
        ->and($record->student?->relationLoaded('squadMemberships'))->toBeTrue()
        ->and($record->student?->squadMemberships->every(fn (StudentSquadMembership $membership): bool => $membership->status === StudentSquadMembership::STATUS_ACTIVE))->toBeTrue();
});

test('data rapor period filter only offers periods from the current tenant', function (): void {
    $currentTenantPeriod = TrainingPeriod::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Periode Tenant Saat Ini',
    ]);
    $otherTenant = Tenant::factory()->create();
    $otherTenantPeriod = TrainingPeriod::factory()->create([
        'tenant_id' => $otherTenant->id,
        'name' => 'Periode Tenant Lain',
    ]);

    expect(PlayerReportResource::getNavigationLabel())->toBe('Daftar Rapor')
        ->and(PlayerReportResource::getNavigationGroup())->toBe('Rapor & Prestasi')
        ->and(PlayerReportResource::periodFilter()->getOptions())
        ->toMatchArray([$currentTenantPeriod->id => 'Periode Tenant Saat Ini'])
        ->not->toHaveKey($otherTenantPeriod->id);
});

test('data rapor menampilkan status upload dan filter roster berdasarkan tim serta kelompok usia', function (): void {
    $period = TrainingPeriod::factory()->create([
        'tenant_id' => $this->tenant->id,
        'start_date' => '2031-01-01',
        'end_date' => '2031-04-30',
    ]);
    $ageClass = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'U 13 Rapor']);
    $squad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age_class_id' => $ageClass->id,
        'name' => 'Tim Rapor Utama',
    ]);
    $otherAgeClass = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'U 15 Rapor']);
    $otherSquad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age_class_id' => $otherAgeClass->id,
        'name' => 'Tim Rapor Lain',
    ]);
    $uploadedStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Siswa Sudah Upload']);
    $missingStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Siswa Belum Upload']);

    foreach ([$uploadedStudent, $missingStudent] as $student) {
        StudentSquadMembership::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $student->id,
            'squad_id' => $squad->id,
            'starts_at' => '2031-01-01',
            'ends_at' => '2031-04-30',
        ]);
    }

    PlayerReport::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $uploadedStudent->id,
        'training_period_id' => $period->id,
        'uploaded_by' => $this->admin->id,
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(ManagePlayerReports::class)
        ->set('tableFilters', [
            'training_period_id' => ['value' => $period->id],
            'squad_id' => ['value' => $squad->id],
            'age_class_id' => ['value' => $ageClass->id],
        ])
        ->assertCanSeeTableRecords([$uploadedStudent, $missingStudent])
        ->assertTableColumnStateSet('report_status', 'Sudah diupload', $uploadedStudent)
        ->assertTableColumnStateSet('report_status', 'Belum diupload', $missingStudent)
        ->assertTableColumnStateSet('student_squad', 'Tim Rapor Utama', $missingStudent)
        ->assertTableColumnStateSet('student_age_class', 'U 13 Rapor', $missingStudent)
        ->assertTableActionVisible('viewReport', $uploadedStudent)
        ->assertTableActionVisible('uploadReport', $uploadedStudent)
        ->assertTableActionVisible('uploadReport', $missingStudent);

    expect($component->instance()->getTableFilterState('training_period_id')['value'])->toBe($period->id);

    expect($component->instance()->getTable()->getFilter('squad_id')?->getOptions())
        ->toMatchArray([$squad->id => 'Tim Rapor Utama'])
        ->not->toHaveKey($otherSquad->id);
});

test('upload rapor dari roster menyimpan rapor pada periode yang sedang difilter', function (): void {
    $period = TrainingPeriod::factory()->create([
        'tenant_id' => $this->tenant->id,
        'start_date' => '2032-01-01',
        'end_date' => '2032-04-30',
    ]);
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id]);
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
        'starts_at' => '2032-01-01',
        'ends_at' => '2032-04-30',
    ]);

    Storage::fake('s3')->put('students/reports/roster-upload.pdf', 'report');

    Livewire::actingAs($this->admin)
        ->test(ManagePlayerReports::class)
        ->set('tableFilters', [
            'training_period_id' => ['value' => $period->id],
        ])
        ->callTableAction('uploadReport', $student, [
            'file_path' => ['students/reports/roster-upload.pdf'],
        ])
        ->assertNotified('Rapor berhasil diunggah');

    expect(PlayerReport::query()
        ->where('student_id', $student->id)
        ->where('training_period_id', $period->id)
        ->exists())->toBeTrue();
});

test('upload rapor dari roster dapat mengganti rapor pada baris siswa yang sudah memiliki rapor', function (): void {
    $period = TrainingPeriod::factory()->create([
        'tenant_id' => $this->tenant->id,
        'start_date' => '2033-01-01',
        'end_date' => '2033-04-30',
    ]);
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id]);
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
        'starts_at' => '2033-01-01',
        'ends_at' => '2033-04-30',
    ]);
    $report = PlayerReport::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'training_period_id' => $period->id,
        'uploaded_by' => $this->admin->id,
        'file_path' => 'students/reports/old-report.pdf',
    ]);

    Storage::fake('s3')->put('students/reports/new-report.pdf', 'new report');

    Livewire::actingAs($this->admin)
        ->test(ManagePlayerReports::class)
        ->set('tableFilters', [
            'training_period_id' => ['value' => $period->id],
        ])
        ->callTableAction('uploadReport', $student, [
            'file_path' => ['students/reports/new-report.pdf'],
        ])
        ->assertNotified('Rapor berhasil diganti');

    expect($report->refresh()->file_path)->toBe('students/reports/new-report.pdf');
});

test('data rapor page uses the new spelling consistently', function (): void {
    $this->get('/app/player-reports')
        ->assertOk()
        ->assertSee('Daftar Rapor')
        ->assertSee('Export Excel')
        ->assertDontSee('Upload Rapor')
        ->assertDontSee('Raport');
});
