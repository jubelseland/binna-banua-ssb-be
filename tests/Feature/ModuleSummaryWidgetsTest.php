<?php

use App\Filament\App\Resources\Squads\StudentAttendances\Pages\ManageStudentAttendances;
use App\Filament\App\Resources\Squads\StudentAttendances\StudentAttendanceResource;
use App\Filament\App\Widgets\StudentSummaryStats;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentAttendanceEntry;
use App\Models\Tenant;
use App\Models\TrainingSession;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use ReflectionMethod;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    $this->actingAs($this->admin);
});

test('module list pages display their relevant summary cards', function (): void {
    $pages = [
        '/app/employees' => [
            'insight' => 'Total personel',
            'removed' => 'Ringkasan personel lama.',
            'breadcrumb' => 'Data Pegawai & Pelatih',
            'title' => 'Daftar Pegawai & Pelatih',
        ],
        '/app/employee-attendances' => [
            'insight' => 'Check-in hari ini',
            'removed' => 'Pantau kehadiran personel pada hari ini.',
            'breadcrumb' => 'Data Absensi Pegawai dan Pelatih',
            'title' => 'Daftar Absensi Pegawai dan Pelatih',
        ],
        '/app/employee-leaves' => [
            'insight' => 'Total pengajuan',
            'removed' => 'Status pengajuan izin personel dalam data SSB.',
            'breadcrumb' => 'Data Izin Pegawai dan Pelatih',
            'title' => 'Daftar Izin Pegawai dan Pelatih',
        ],
        '/app/list-teams' => [
            'insight' => 'Tim aktif',
            'removed' => 'Komposisi tim dan siswa aktif dalam SSB.',
            'breadcrumb' => 'Data Manajemen Tim',
            'title' => 'Daftar Manajemen Tim',
        ],
        '/app/student-attendances' => [
            'insight' => 'Catatan hari ini',
            'removed' => 'Rekap kehadiran siswa yang tercatat hari ini.',
            'breadcrumb' => 'Data Absensi Siswa',
            'title' => 'Daftar Absensi Siswa',
        ],
        '/app/student-leaves' => [
            'insight' => 'Total pengajuan',
            'removed' => 'Pantau pengajuan izin dan status persetujuannya.',
            'breadcrumb' => 'Data Izin Siswa',
            'title' => 'Daftar Izin Siswa',
        ],
        '/app/students' => [
            'insight' => 'Total siswa',
            'removed' => 'Status siswa dalam data SSB.',
            'breadcrumb' => 'Data Siswa',
            'title' => 'Daftar Siswa',
        ],
        '/app/injuries' => [
            'insight' => 'Siswa cedera aktif',
            'removed' => 'Kondisi penanganan cedera siswa yang tercatat.',
            'breadcrumb' => 'Data Siswa Cedera',
            'title' => 'Daftar Siswa Cedera',
        ],
    ];

    foreach ($pages as $path => $labels) {
        $this->get($path)
            ->assertOk()
            ->assertSee('ssb-student-summary__grid', false)
            ->assertSee($labels['insight'])
            ->assertSee($labels['breadcrumb'])
            ->assertSeeInOrder([$labels['breadcrumb'], 'Daftar'])
            ->assertSee($labels['title'])
            ->assertDontSee($labels['removed'])
            ->assertDontSee('Tren ');
    }
});

test('student summary includes inactive accepted students that need activation', function (): void {
    Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'registration_status' => 'accepted',
        'player_status' => 'inactive',
    ]);

    $method = new ReflectionMethod(StudentSummaryStats::class, 'getViewData');
    $summary = $method->invoke(new StudentSummaryStats);
    $card = collect($summary['cards'])->firstWhere('label', 'Perlu diaktifkan');

    expect($card['value'])->toBe('1');
});

test('student attendance page does not display manual record attendance action', function (): void {
    $this->get('/app/student-attendances')
        ->assertOk()
        ->assertDontSee('Catat Absensi');
});

test('student attendance shows latest sessions first and hides correction for closed sessions', function (): void {
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id]);
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $olderSession = TrainingSession::factory()->create([
        'tenant_id' => $this->tenant->id,
        'squad_id' => $squad->id,
        'training_period_id' => null,
        'session_date' => now()->subDay()->toDateString(),
    ]);
    $latestSession = TrainingSession::factory()->create([
        'tenant_id' => $this->tenant->id,
        'squad_id' => $squad->id,
        'training_period_id' => null,
        'session_date' => now()->toDateString(),
        'attendance_opened_at' => now(),
    ]);
    $closedSession = TrainingSession::factory()->create([
        'tenant_id' => $this->tenant->id,
        'squad_id' => $squad->id,
        'training_period_id' => null,
        'session_date' => now()->addDay()->toDateString(),
        'attendance_opened_at' => now(),
        'attendance_closed_at' => now(),
    ]);
    $olderEntry = StudentAttendanceEntry::factory()->create([
        'tenant_id' => $this->tenant->id,
        'training_session_id' => $olderSession->id,
        'student_id' => $student->id,
    ]);
    $latestEntry = StudentAttendanceEntry::factory()->create([
        'tenant_id' => $this->tenant->id,
        'training_session_id' => $latestSession->id,
        'student_id' => $student->id,
    ]);
    $closedEntry = StudentAttendanceEntry::factory()->create([
        'tenant_id' => $this->tenant->id,
        'training_session_id' => $closedSession->id,
        'student_id' => $student->id,
    ]);

    expect(StudentAttendanceResource::getEloquentQuery()->pluck('id')->all())
        ->toBe([$closedEntry->id, $latestEntry->id, $olderEntry->id]);

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    Livewire::actingAs($this->admin)
        ->test(ManageStudentAttendances::class)
        ->assertSee('Status Sesi')
        ->assertSee('Absensi ditutup')
        ->assertTableActionVisible('editAttendance', $latestEntry)
        ->assertTableActionHidden('editAttendance', $closedEntry);
});
