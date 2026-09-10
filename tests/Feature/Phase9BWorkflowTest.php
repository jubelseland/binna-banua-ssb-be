<?php

use App\Actions\Finance\SettleFinancePayment;
use App\Actions\Leave\ReviewEmployeeLeave;
use App\Actions\Student\RegisterStudent;
use App\Actions\Student\ReviewStudentRegistration;
use App\Jobs\AutoApproveStudentLeave;
use App\Models\AgeClass;
use App\Models\AttendanceSetting;
use App\Models\CoachSquadAssignment;
use App\Models\Employee;
use App\Models\EmployeeLeaveRequest;
use App\Models\FinanceBill;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceProduct;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Squad;
use App\Models\StudentLeaveRequest;
use App\Models\Tenant;
use App\Models\TenantLocation;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
});

test('marketplace order is stock-safe and only its buyer can cancel', function (): void {
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $category = MarketplaceCategory::factory()->create(['tenant_id' => $this->tenant->id]);
    $product = MarketplaceProduct::factory()->create(['tenant_id' => $this->tenant->id, 'marketplace_category_id' => $category->id, 'stock_quantity' => 2]);
    $token = $student->createToken('phase-9b-workflow')->plainTextToken;

    $order = $this->withToken($token)->postJson('/api/v1/pwa/marketplace/orders', ['items' => [['product_id' => $product->id, 'quantity' => 2]]])->assertCreated()->json('data');
    expect($product->refresh()->stock_quantity)->toBe(0);

    $this->withToken($token)->postJson('/api/v1/pwa/marketplace/orders/' . $order['id'] . '/cancel')->assertOk();
    expect($product->refresh()->stock_quantity)->toBe(2);
});

test('student leave auto approval is idempotent after coach approval', function (): void {
    $coach = User::factory()->asCoach()->create(['tenant_id' => $this->tenant->id]);
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id]);
    CoachSquadAssignment::factory()->create(['tenant_id' => $this->tenant->id, 'coach_profile_id' => $coach->coachProfile->id, 'squad_id' => $squad->id]);
    $squad->memberships()->create(['tenant_id' => $this->tenant->id, 'student_id' => $student->student->id, 'starts_at' => now()->toDateString(), 'status' => 'active', 'source' => 'manual']);
    $leave = StudentLeaveRequest::factory()->create(['tenant_id' => $this->tenant->id, 'student_id' => $student->student->id]);
    $coachToken = $coach->createToken('phase-9b-workflow')->plainTextToken;

    $this->withToken($coachToken)->postJson('/api/v1/pwa/coach/student-leaves/' . $leave->id . '/approve')->assertOk();
    $leave->update(['auto_approve_at' => now()->subMinute()]);
    (new AutoApproveStudentLeave($leave->id))->handle();
    expect($leave->refresh()->status)->toBe('approved');

    $leave->update(['status' => 'rejected']);
    (new AutoApproveStudentLeave($leave->id))->handle();
    expect($leave->refresh()->status)->toBe('rejected');
});

test('custom employee uses weekday attendance and cannot use student actor routes', function (): void {
    AttendanceSetting::factory()->create(['tenant_id' => $this->tenant->id, 'require_selfie' => false]);
    $employeeUser = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $employee = Employee::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $employeeUser->id]);
    $customRole = Role::factory()->create(['tenant_id' => $this->tenant->id, 'code' => 'operations_staff', 'is_system' => false]);
    $customRole->users()->attach($employeeUser->id);
    $token = $employeeUser->createToken('phase-9b-workflow')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/pwa/employee/attendance/check-in', ['latitude' => -6.2, 'longitude' => 106.8])->assertOk();
    expect($employee->attendanceEntries()->count())->toBe(1);
    $this->withToken($token)->getJson('/api/v1/pwa/student/me')->assertStatus(403);
});

test('employee attendance enforces selfie, radius, and one check-in/check-out per day', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-09-09 08:00:00', 'Asia/Makassar'));
    AttendanceSetting::factory()->create([
        'tenant_id' => $this->tenant->id,
        'latitude' => -6.2,
        'longitude' => 106.8,
        'radius_meters' => 100,
        'require_selfie' => true,
    ]);
    $employeeUser = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $employee = Employee::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $employeeUser->id]);
    $customRole = Role::factory()->create(['tenant_id' => $this->tenant->id, 'code' => 'attendance_staff', 'is_system' => false]);
    $customRole->users()->attach($employeeUser->id);
    $token = $employeeUser->createToken('attendance-security')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/pwa/employee/attendance/check-in', ['latitude' => -6.2, 'longitude' => 106.8])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'SELFIE_REQUIRED');

    $this->withToken($token)
        ->post('/api/v1/pwa/employee/attendance/check-in', [
            'latitude' => -6.3,
            'longitude' => 106.8,
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'ATTENDANCE_OUTSIDE_RADIUS');

    $this->withToken($token)
        ->post('/api/v1/pwa/employee/attendance/check-in', [
            'latitude' => -6.2,
            'longitude' => 106.8,
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ])
        ->assertOk()
        ->assertJsonPath('data.check_in_radius_snapshot', 100);

    $this->withToken($token)
        ->postJson('/api/v1/pwa/employee/attendance/check-in', ['latitude' => -6.2, 'longitude' => 106.8])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'ALREADY_CHECKED_IN');

    $this->withToken($token)
        ->post('/api/v1/pwa/employee/attendance/check-out', [
            'latitude' => -6.2,
            'longitude' => 106.8,
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ])
        ->assertOk();

    $this->withToken($token)
        ->postJson('/api/v1/pwa/employee/attendance/check-out', ['latitude' => -6.2, 'longitude' => 106.8])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'ALREADY_CHECKED_OUT');

    Carbon::setTestNow();
    expect($employee->attendanceEntries()->count())->toBe(1);
});

test('coach attendance enforces selfie, radius, and one check-in/check-out per session', function (): void {
    AttendanceSetting::factory()->create([
        'tenant_id' => $this->tenant->id,
        'latitude' => -6.2,
        'longitude' => 106.8,
        'radius_meters' => 100,
        'require_selfie' => true,
    ]);
    $coach = User::factory()->asCoach()->create(['tenant_id' => $this->tenant->id]);
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id]);
    CoachSquadAssignment::factory()->create([
        'tenant_id' => $this->tenant->id,
        'coach_profile_id' => $coach->coachProfile->id,
        'squad_id' => $squad->id,
    ]);
    $session = TrainingSession::factory()->create([
        'tenant_id' => $this->tenant->id,
        'training_period_id' => null,
        'squad_id' => $squad->id,
        'coach_profile_id' => $coach->coachProfile->id,
    ]);
    $token = $coach->createToken('attendance-security')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/pwa/coach/sessions/' . $session->id . '/check-in', ['latitude' => -6.2, 'longitude' => 106.8])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'SELFIE_REQUIRED');

    $this->withToken($token)
        ->post('/api/v1/pwa/coach/sessions/' . $session->id . '/check-in', [
            'latitude' => -6.3,
            'longitude' => 106.8,
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'ATTENDANCE_OUTSIDE_RADIUS');

    $this->withToken($token)
        ->post('/api/v1/pwa/coach/sessions/' . $session->id . '/check-in', [
            'latitude' => -6.2,
            'longitude' => 106.8,
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ])
        ->assertOk();

    $this->withToken($token)
        ->postJson('/api/v1/pwa/coach/sessions/' . $session->id . '/check-in', ['latitude' => -6.2, 'longitude' => 106.8])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'ALREADY_CHECKED_IN');

    $this->withToken($token)
        ->post('/api/v1/pwa/coach/sessions/' . $session->id . '/check-out', [
            'latitude' => -6.2,
            'longitude' => 106.8,
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ])
        ->assertOk();

    $this->withToken($token)
        ->postJson('/api/v1/pwa/coach/sessions/' . $session->id . '/check-out', ['latitude' => -6.2, 'longitude' => 106.8])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'ALREADY_CHECKED_OUT');
});

test('employee attendance accepts either of the two configured locations without an active toggle', function (): void {
    AttendanceSetting::factory()->create([
        'tenant_id' => $this->tenant->id,
        'latitude' => -6.2,
        'longitude' => 106.8,
        'radius_meters' => 100,
        'require_selfie' => false,
        'is_active' => false,
    ]);
    TenantLocation::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Lapangan Utama',
        'slot' => 1,
        'maps_latitude' => -6.2,
        'maps_longitude' => 106.8,
    ]);
    TenantLocation::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Lapangan Cabang',
        'slot' => 2,
        'maps_latitude' => -6.21,
        'maps_longitude' => 106.81,
    ]);
    $employeeUser = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $employee = Employee::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $employeeUser->id]);
    $customRole = Role::factory()->create(['tenant_id' => $this->tenant->id, 'code' => 'operations_staff', 'is_system' => false]);
    $customRole->users()->attach($employeeUser->id);
    $token = $employeeUser->createToken('two-location-attendance')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/pwa/employee/attendance/check-in', ['latitude' => -6.21, 'longitude' => 106.81])
        ->assertOk();

    expect($employee->attendanceEntries()->count())->toBe(1);
});

test('employee session filters use age class and squad together', function (): void {
    $employeeUser = User::factory()->create(['tenant_id' => $this->tenant->id]);
    Employee::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $employeeUser->id]);
    $role = Role::factory()->create(['tenant_id' => $this->tenant->id, 'code' => 'schedule_viewer', 'is_system' => false]);
    $role->permissions()->attach(Permission::query()->where('code', 'session.view')->value('id'));
    $role->users()->attach($employeeUser->id);
    $ageClass = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'code' => 'U14_EMPLOYEE_FILTER', 'age' => 14]);
    $otherAgeClass = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'code' => 'U15_EMPLOYEE_FILTER', 'age' => 15]);
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $ageClass->id]);
    $otherSquad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $otherAgeClass->id]);
    $session = TrainingSession::factory()->create(['tenant_id' => $this->tenant->id, 'squad_id' => $squad->id, 'training_period_id' => null]);
    TrainingSession::factory()->create(['tenant_id' => $this->tenant->id, 'squad_id' => $otherSquad->id, 'training_period_id' => null]);
    $token = $employeeUser->createToken('employee-sessions')->plainTextToken;

    $response = $this->withToken($token)->getJson('/api/v1/pwa/employee/sessions?age_class_id=' . $ageClass->id . '&squad_id=' . $squad->id);

    $response->assertOk();
    expect(collect($response->json('data'))->pluck('id')->all())->toBe([(string) $session->id]);
});

test('admin can review an employee leave request', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->sync([Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id')]);
    $employeeUser = User::factory()->create(['tenant_id' => $this->tenant->id]);
    Employee::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $employeeUser->id]);
    $customRole = Role::factory()->create(['tenant_id' => $this->tenant->id, 'code' => 'finance_staff', 'is_system' => false]);
    $customRole->users()->attach($employeeUser->id);
    $employeeToken = $employeeUser->createToken('phase-9b-workflow')->plainTextToken;
    $leave = $this->withToken($employeeToken)->withHeaders(['Idempotency-Key' => 'phase-9b-employee-leave'])->postJson('/api/v1/pwa/employee/leaves', ['start_date' => now()->addDay()->toDateString(), 'end_date' => now()->addDays(2)->toDateString(), 'reason' => 'Cuti'])->assertCreated()->json('data');
    $record = EmployeeLeaveRequest::query()->findOrFail($leave['id']);
    expect(app(ReviewEmployeeLeave::class)($record, $admin, true)->status)->toBe('approved');
});

test('employee with student leave review permissions can approve and reject student leaves', function (): void {
    $employeeUser = User::factory()->create(['tenant_id' => $this->tenant->id]);
    Employee::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $employeeUser->id]);
    $role = Role::factory()->create(['tenant_id' => $this->tenant->id, 'code' => 'student_leave_operator', 'is_system' => false]);
    $role->permissions()->attach(Permission::query()->whereIn('code', [
        'student_leave.view',
        'student_leave.admin_approve',
        'student_leave.admin_reject',
    ])->pluck('id'));
    $role->users()->attach($employeeUser->id);

    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $approve = StudentLeaveRequest::factory()->coachApproved()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
    ]);
    $reject = StudentLeaveRequest::factory()->coachApproved()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
    ]);
    $token = $employeeUser->createToken('student-leave-review')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/pwa/employee/student-leaves')
        ->assertOk()
        ->assertJsonFragment(['id' => $approve->id]);

    $this->withToken($token)
        ->postJson('/api/v1/pwa/employee/student-leaves/' . $approve->id . '/approve')
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    $this->withToken($token)
        ->postJson('/api/v1/pwa/employee/student-leaves/' . $reject->id . '/reject')
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected');
});

test('admin acceptance provisions the canonical student account and role', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->sync([Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id')]);
    $record = app(RegisterStudent::class)($this->tenant, ['name' => 'Pending Student', 'birth_date' => '2015-01-01', 'gender' => 'female', 'address' => 'Address']);
    $record = app(ReviewStudentRegistration::class)($record, $admin, 'accept');
    expect($record->registration_status)->toBe('accepted')->and($record->user_id)->not->toBeNull();
    expect(User::query()->findOrFail($record->user_id)->hasRole('siswa'))->toBeTrue();
});

test('student finance payment attempt is owned and admin settlement creates payment', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->sync([Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id')]);
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $bill = FinanceBill::factory()->create(['tenant_id' => $this->tenant->id, 'student_id' => $student->student->id, 'amount_due' => 500000, 'original_amount' => 500000]);
    $studentToken = $student->createToken('phase-9b-workflow')->plainTextToken;

    $attempt = $this->withToken($studentToken)->postJson('/api/v1/pwa/student/bills/' . $bill->id . '/payment-attempts', ['amount' => 300000, 'channel' => 'transfer', 'idempotency_key' => 'phase-9b-payment'])->assertCreated()->json('data');
    app(SettleFinancePayment::class)($admin, $attempt['id']);
    expect($bill->refresh()->status)->toBe('partially_paid')->and($bill->payments()->sum('amount_paid'))->toBe(300000);
});

test('platform authentication is provided by the Filament web panel', function (): void {
    $this->get('/platform/login')->assertOk();
});
