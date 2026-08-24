<?php

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\ParentStudent;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('streams an attendance csv scoped to the admins tenant', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    $batch = Batch::factory()->create(['tenant_id' => $tenant->id, 'name' => 'U-12']);
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
        'name' => 'Siswa Export',
    ]);
    $schedule = Schedule::factory()->create([
        'batch_id' => $batch->id,
        'session_date' => '2026-08-20',
        'location' => 'Lapangan Utama',
    ]);
    Attendance::factory()->create([
        'schedule_id' => $schedule->id,
        'student_id' => $student->id,
        'recorded_by' => $admin->id,
        'status' => 'hadir',
        'note' => 'Tepat waktu',
    ]);

    $otherTenant = Tenant::factory()->create();
    $otherBatch = Batch::factory()->create(['tenant_id' => $otherTenant->id]);
    $otherStudent = Student::factory()->create([
        'tenant_id' => $otherTenant->id,
        'batch_id' => $otherBatch->id,
        'name' => 'Tidak Boleh Terlihat',
    ]);
    $otherSchedule = Schedule::factory()->create(['batch_id' => $otherBatch->id]);
    Attendance::factory()->create([
        'schedule_id' => $otherSchedule->id,
        'student_id' => $otherStudent->id,
    ]);

    Sanctum::actingAs($admin);

    $response = $this->get('/api/v1/reports/attendance/export?date_from=2026-08-01&date_to=2026-08-31');

    $response->assertSuccessful()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertHeader('Content-Disposition');

    $content = $response->streamedContent();

    expect($content)
        ->toContain('Nama siswa')
        ->toContain('Siswa Export')
        ->toContain('Tepat waktu')
        ->not->toContain('Tidak Boleh Terlihat');
});

it('restricts a parent export to the selected child', function (): void {
    $tenant = Tenant::factory()->create();
    $parent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    $batch = Batch::factory()->create(['tenant_id' => $tenant->id]);
    $child = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
        'name' => 'Anak Sendiri',
    ]);
    $otherChild = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
        'name' => 'Anak Orang Lain',
    ]);
    ParentStudent::factory()->create([
        'user_id' => $parent->id,
        'student_id' => $child->id,
    ]);
    $schedule = Schedule::factory()->create(['batch_id' => $batch->id]);
    Attendance::factory()->create([
        'schedule_id' => $schedule->id,
        'student_id' => $child->id,
    ]);
    Attendance::factory()->create([
        'schedule_id' => $schedule->id,
        'student_id' => $otherChild->id,
    ]);

    Sanctum::actingAs($parent);

    $response = $this->get('/api/v1/reports/attendance/export?student_id=' . $child->id);

    $response->assertSuccessful();

    expect($response->streamedContent())
        ->toContain('Anak Sendiri')
        ->not->toContain('Anak Orang Lain');
});

it('rejects an export without a child filter for a parent', function (): void {
    $tenant = Tenant::factory()->create();
    $parent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);

    Sanctum::actingAs($parent);

    $this->getJson('/api/v1/reports/attendance/export')
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'VALIDATION_ERROR');
});

it('does not expose attendance exports to students', function (): void {
    $studentUser = User::factory()->create(['role' => UserRole::Siswa]);

    Sanctum::actingAs($studentUser);

    $this->getJson('/api/v1/reports/attendance/export')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE');
});
