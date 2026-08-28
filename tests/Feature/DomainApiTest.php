<?php

use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;

it('keeps the domain relationships linked without parent accounts', function (): void {
    $tenant = Tenant::factory()->create();
    $studentUser = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $studentUser->id,
        'birth_year' => 2016,
    ]);
    $guardian = StudentGuardian::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
    ]);
    $employeeUser = User::factory()->pelatih()->create(['tenant_id' => $tenant->id]);
    $employee = Employee::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $employeeUser->id,
    ]);
    $coachProfile = CoachProfile::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => $employee->id,
    ]);

    expect($student->fresh()->guardians->first()->is($guardian))->toBeTrue()
        ->and($employee->fresh()->user->is($employeeUser))->toBeTrue()
        ->and($employee->fresh()->coachProfile->is($coachProfile))->toBeTrue()
        ->and($employeeUser->fresh()->employee->is($employee))->toBeTrue()
        ->and($student->fresh()->parents)->toBeEmpty();
});

it('allows a student to view and update only their own profile and guardian contact', function (): void {
    $tenant = Tenant::factory()->create();
    $studentUser = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($studentUser, 'siswa');
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $studentUser->id,
        'name' => 'Pemain Sendiri',
        'birth_year' => 2016,
    ]);
    $guardian = StudentGuardian::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'phone' => '081234567890',
    ]);

    Sanctum::actingAs($studentUser);

    $this->getJson('/api/v1/student/me')
        ->assertSuccessful()
        ->assertJsonPath('data.name', 'Pemain Sendiri')
        ->assertJsonPath('data.birth_year', 2016);

    $this->patchJson('/api/v1/student/me', ['address' => 'Alamat baru'])
        ->assertSuccessful()
        ->assertJsonPath('data.address', 'Alamat baru');

    $this->getJson('/api/v1/student/guardians')
        ->assertSuccessful()
        ->assertJsonPath('data.0.id', (string) $guardian->id);

    $this->patchJson('/api/v1/student/guardians/' . $guardian->id, ['phone' => '081298765432'])
        ->assertSuccessful()
        ->assertJsonPath('data.phone', '081298765432');
});

it('supports admin CRUD, tenant isolation, phone validation, and CSV import', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($admin, 'admin_staff');
    $otherTenant = Tenant::factory()->create();
    $otherAdmin = User::factory()->create(['tenant_id' => $otherTenant->id]);
    assignIdentityRole($otherAdmin, 'admin_staff');

    Sanctum::actingAs($admin);

    $studentResponse = $this->postJson('/api/v1/admin/students', [
        'player_number' => 'P-001',
        'name' => 'Pemain Admin',
        'birth_year' => 2015,
        'join_date' => '2026-08-28',
    ])->assertCreated();
    $studentId = $studentResponse->json('data.id');

    $this->postJson('/api/v1/admin/students', [
        'player_number' => 'P-001',
        'name' => 'Duplikat',
        'birth_year' => 2015,
        'join_date' => '2026-08-28',
    ])->assertUnprocessable()
        ->assertJsonPath('errors.player_number.0', 'Nomor pemain sudah terdaftar');

    $this->postJson('/api/v1/admin/student-guardians', [
        'student_id' => $studentId,
        'name' => 'Wali Utama',
        'relation' => 'ibu',
        'phone' => '081234567890',
    ])->assertCreated();

    $this->postJson('/api/v1/admin/employees', [
        'employee_number' => 'EMP-001',
        'full_name' => 'Pelatih Admin',
        'employee_type' => 'coach',
        'phone' => '081234567891',
        'join_date' => '2026-08-28',
    ])->assertCreated();
    $employeeId = Employee::query()->where('employee_number', 'EMP-001')->value('id');

    $this->postJson('/api/v1/admin/coach-profiles', [
        'employee_id' => $employeeId,
        'specialization' => 'Teknik dasar',
        'license_number' => 'LIC-001',
    ])->assertCreated();

    $this->getJson('/api/v1/admin/students/' . $studentId)
        ->assertSuccessful()
        ->assertJsonPath('data.id', $studentId);

    Sanctum::actingAs($otherAdmin);
    $this->getJson('/api/v1/admin/students/' . $studentId)
        ->assertNotFound()
        ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND');

    Sanctum::actingAs($admin);
    $this->post('/api/v1/admin/students/import', [
        'file' => UploadedFile::fake()->createWithContent(
            'students.csv',
            "name,birth_year,player_number,join_date\nHasil Import,2017,P-002,2026-08-28\n",
        ),
    ])->assertSuccessful()
        ->assertJsonPath('data.imported', 1);

    $this->postJson('/api/v1/admin/employees', [
        'employee_number' => 'EMP-002',
        'full_name' => 'Nomor Tidak Valid',
        'employee_type' => 'staff',
        'phone' => 'bukan nomor',
        'join_date' => '2026-08-28',
    ])->assertUnprocessable()
        ->assertJsonPath('errors.phone.0', 'Format nomor telepon tidak valid');
});

it('exposes the coach profile through the linked employee account', function (): void {
    $tenant = Tenant::factory()->create();
    $coachUser = User::factory()->pelatih()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($coachUser, 'pelatih');
    $employee = Employee::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $coachUser->id,
        'employee_type' => 'coach',
    ]);
    $profile = CoachProfile::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => $employee->id,
        'specialization' => 'Kiper',
    ]);

    Sanctum::actingAs($coachUser);

    $this->getJson('/api/v1/coach/me')
        ->assertSuccessful()
        ->assertJsonPath('data.id', (string) $profile->id)
        ->assertJsonPath('data.employee_id', (string) $employee->id)
        ->assertJsonPath('data.specialization', 'Kiper');

    $this->patchJson('/api/v1/coach/me', ['specialization' => 'Teknik'])
        ->assertSuccessful()
        ->assertJsonPath('data.specialization', 'Teknik');
});
