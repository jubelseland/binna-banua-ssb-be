<?php

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Coach;
use App\Models\ParentStudent;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function scheduleFixture(Tenant $tenant): array
{
    $coachUser = User::factory()->pelatih()->create(['tenant_id' => $tenant->id]);
    $coach = Coach::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $coachUser->id,
    ]);
    $batch = Batch::factory()->create([
        'tenant_id' => $tenant->id,
        'coach_id' => $coach->id,
    ]);

    return [$coachUser, $coach, $batch];
}

it('allows an admin to create and list tenant schedules', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    [, $coach, $batch] = scheduleFixture($tenant);
    $otherBatch = Batch::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    Schedule::factory()->create(['batch_id' => $otherBatch->id, 'session_date' => '2026-08-20']);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/schedules', [
        'batch_id' => $batch->id,
        'coach_id' => $coach->id,
        'session_date' => '2026-08-25',
        'start_time' => '08:00',
        'end_time' => '10:00',
        'location' => 'Lapangan Utama',
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Jadwal berhasil dibuat')
        ->assertJsonPath('data.batch_id', $batch->id)
        ->assertJsonPath('data.session_date', '2026-08-25');

    $this->getJson('/api/v1/schedules?per_page=10')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.location', 'Lapangan Utama');
});

it('forces a coach to own schedules created from the api', function (): void {
    $tenant = Tenant::factory()->create();
    [$coachUser, $coach, $batch] = scheduleFixture($tenant);
    $otherCoach = Coach::factory()->create(['tenant_id' => $tenant->id]);

    Sanctum::actingAs($coachUser);

    $this->postJson('/api/v1/schedules', [
        'batch_id' => $batch->id,
        'coach_id' => $otherCoach->id,
        'session_date' => '2026-08-25',
        'start_time' => '15:00',
        'end_time' => '17:00',
    ])->assertCreated();

    expect(Schedule::query()->first()->coach_id)->toBe($coach->id);
});

it('rejects an invalid schedule time range', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    [, , $batch] = scheduleFixture($tenant);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/schedules', [
        'batch_id' => $batch->id,
        'session_date' => '2026-08-25',
        'start_time' => '10:00',
        'end_time' => '08:00',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'VALIDATION_ERROR')
        ->assertJsonPath('errors.end_time.0', 'Waktu selesai harus setelah waktu mulai');
});

it('records bulk attendance and exposes history to a parent', function (): void {
    $tenant = Tenant::factory()->create();
    [$coachUser, $coach, $batch] = scheduleFixture($tenant);
    $parent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    $child = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
        'name' => 'Anak Terdaftar',
    ]);
    $otherChild = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
        'name' => 'Anak Lain',
    ]);
    ParentStudent::factory()->create([
        'user_id' => $parent->id,
        'student_id' => $child->id,
    ]);
    $schedule = Schedule::factory()->create([
        'batch_id' => $batch->id,
        'coach_id' => $coach->id,
        'session_date' => '2026-08-25',
    ]);

    Sanctum::actingAs($coachUser);

    $this->postJson('/api/v1/schedules/' . $schedule->id . '/attendances/bulk', [
        'attendances' => [
            ['student_id' => $child->id, 'status' => 'hadir'],
            ['student_id' => $otherChild->id, 'status' => 'izin', 'note' => 'Izin keluarga'],
        ],
    ])
        ->assertSuccessful()
        ->assertJsonPath('message', 'Absensi berhasil dicatat')
        ->assertJsonCount(2, 'data');

    expect(Attendance::query()->where('schedule_id', $schedule->id)->count())->toBe(2);

    Sanctum::actingAs($parent);

    $this->getJson('/api/v1/students/' . $child->id . '/attendances')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.status', 'hadir');

    $this->getJson('/api/v1/students/' . $otherChild->id . '/attendances')
        ->assertNotFound()
        ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND');
});

it('does not allow attendance for a student outside the schedule batch', function (): void {
    $tenant = Tenant::factory()->create();
    [$coachUser, $coach, $batch] = scheduleFixture($tenant);
    $otherBatch = Batch::factory()->create(['tenant_id' => $tenant->id]);
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $otherBatch->id,
    ]);
    $schedule = Schedule::factory()->create([
        'batch_id' => $batch->id,
        'coach_id' => $coach->id,
    ]);

    Sanctum::actingAs($coachUser);

    $this->postJson('/api/v1/schedules/' . $schedule->id . '/attendances/bulk', [
        'attendances' => [
            ['student_id' => $student->id, 'status' => 'hadir'],
        ],
    ])
        ->assertNotFound()
        ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND');
});

it('requires the coach role to record attendance', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    [, $coach, $batch] = scheduleFixture($tenant);
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
    ]);
    $schedule = Schedule::factory()->create([
        'batch_id' => $batch->id,
        'coach_id' => $coach->id,
    ]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/schedules/' . $schedule->id . '/attendances/bulk', [
        'attendances' => [
            ['student_id' => $student->id, 'status' => 'hadir'],
        ],
    ])
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE');
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
