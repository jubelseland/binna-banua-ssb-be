<?php

use App\Filament\App\Resources\EmployeeLeaves\Pages\ManageEmployeeLeaves;
use App\Models\Employee;
use App\Models\EmployeeLeaveRequest;
use App\Models\Role;
use App\Models\StudentLeaveRequest;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
});

function employeeWithPwaAccess(Tenant $tenant): array
{
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $employee = Employee::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id]);
    $role = Role::factory()->create(['tenant_id' => $tenant->id, 'code' => 'leave_policy_employee_' . uniqid()]);
    $role->users()->attach($user->id);

    return [$user, $employee];
}

test('employee leave submission is idempotent and rejects active date overlap', function (): void {
    [$employeeUser, $employee] = employeeWithPwaAccess($this->tenant);
    $token = $employeeUser->createToken('leave-policy')->plainTextToken;
    $headers = ['Idempotency-Key' => 'employee-leave-1'];
    $payload = [
        'start_date' => '2035-09-10',
        'end_date' => '2035-09-12',
        'reason' => 'Cuti keluarga',
    ];

    $first = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/pwa/employee/leaves', $payload)->assertCreated();
    $second = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/pwa/employee/leaves', $payload)->assertOk();

    expect(EmployeeLeaveRequest::query()->where('employee_id', $employee->id)->count())->toBe(1)
        ->and($second->json('data.id'))->toBe($first->json('data.id'));

    $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'employee-leave-2'])
        ->postJson('/api/v1/pwa/employee/leaves', [
            'start_date' => '2035-09-12',
            'end_date' => '2035-09-15',
            'reason' => 'Keperluan lain',
        ])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'LEAVE_DATE_OVERLAP')
        ->assertJsonPath('errors.existing_status', 'submitted')
        ->assertJsonPath('errors.can_submit_again_after', null);
});

test('rejected employee leave can be resubmitted with a new idempotency key', function (): void {
    [$employeeUser, $employee] = employeeWithPwaAccess($this->tenant);
    $leave = EmployeeLeaveRequest::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee->id,
        'start_date' => '2035-10-10',
        'end_date' => '2035-10-12',
        'status' => 'rejected',
        'reviewed_at' => now(),
    ]);

    $response = $this->withToken($employeeUser->createToken('leave-resubmit')->plainTextToken)
        ->withHeaders(['Idempotency-Key' => 'employee-leave-resubmit'])
        ->postJson('/api/v1/pwa/employee/leaves', [
            'start_date' => $leave->start_date->toDateString(),
            'end_date' => $leave->end_date->toDateString(),
            'reason' => 'Diajukan ulang setelah diperbaiki',
        ]);

    $response->assertCreated();
    expect(EmployeeLeaveRequest::query()->where('employee_id', $employee->id)->count())->toBe(2);
});

test('student leave uses tenant notice settings and blocks active overlap', function (): void {
    $studentUser = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    TenantSetting::query()->updateOrCreate(
        ['tenant_id' => $this->tenant->id],
        ['student_leave_min_notice_days' => 2],
    );
    $token = $studentUser->createToken('student-leave-policy')->plainTextToken;

    $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'student-leave-too-soon'])
        ->postJson('/api/v1/pwa/student/leaves', [
            'start_date' => Carbon::today()->toDateString(),
            'end_date' => Carbon::tomorrow()->toDateString(),
            'reason' => 'Sakit',
        ])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'LEAVE_MIN_NOTICE')
        ->assertJsonPath('errors.minimum_notice_days', 2);

    $validStart = Carbon::today()->addDays(3);
    $first = $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'student-leave-valid'])
        ->postJson('/api/v1/pwa/student/leaves', [
            'start_date' => $validStart->toDateString(),
            'end_date' => $validStart->copy()->addDay()->toDateString(),
            'reason' => 'Sakit',
        ])
        ->assertCreated();

    $this->withToken($token)
        ->withHeaders(['Idempotency-Key' => 'student-leave-overlap'])
        ->postJson('/api/v1/pwa/student/leaves', [
            'start_date' => $validStart->copy()->addDay()->toDateString(),
            'end_date' => $validStart->copy()->addDays(2)->toDateString(),
            'reason' => 'Sakit lanjutan',
        ])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'LEAVE_DATE_OVERLAP')
        ->assertJsonPath('errors.existing_leave_id', $first->json('data.id'));

    expect(StudentLeaveRequest::query()->where('student_id', $studentUser->student->id)->count())->toBe(1);
});

test('employee leave cooldown returns the next submission time', function (): void {
    [$employeeUser, $employee] = employeeWithPwaAccess($this->tenant);
    TenantSetting::query()->updateOrCreate(
        ['tenant_id' => $this->tenant->id],
        ['employee_leave_cooldown_days' => 2],
    );
    EmployeeLeaveRequest::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee->id,
        'status' => 'rejected',
        'reviewed_at' => now()->subDay(),
    ]);

    $this->withToken($employeeUser->createToken('leave-cooldown')->plainTextToken)
        ->withHeaders(['Idempotency-Key' => 'employee-leave-cooldown'])
        ->postJson('/api/v1/pwa/employee/leaves', [
            'start_date' => '2035-11-10',
            'end_date' => '2035-11-12',
            'reason' => 'Cuti',
        ])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'LEAVE_RESUBMISSION_COOLDOWN')
        ->assertJsonPath('errors.cooldown_days', 2);
});

test('coach can use the shared employee leave flow with the coach actor', function (): void {
    $coach = User::factory()->asCoach()->create(['tenant_id' => $this->tenant->id]);

    $this->withToken($coach->createToken('coach-leave')->plainTextToken)
        ->withHeaders([
            'X-Active-Actor' => 'coach',
            'Idempotency-Key' => 'coach-leave-1',
        ])
        ->postJson('/api/v1/pwa/employee/leaves', [
            'start_date' => '2035-12-10',
            'end_date' => '2035-12-12',
            'reason' => 'Keperluan keluarga',
        ])
        ->assertCreated()
        ->assertJsonPath('data.employee_id', $coach->employee->id);
});

test('admin can review employee leave with a review note', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    [$employeeUser, $employee] = employeeWithPwaAccess($this->tenant);
    $leave = EmployeeLeaveRequest::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee->id,
        'status' => 'submitted',
    ]);

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    Livewire::actingAs($admin)
        ->test(ManageEmployeeLeaves::class)
        ->callAction(TestAction::make('reject')->table($leave), ['review_notes' => 'Jadwal operasional belum memungkinkan.'])
        ->assertNotified();

    expect($leave->refresh()->status)->toBe('rejected')
        ->and($leave->review_notes)->toBe('Jadwal operasional belum memungkinkan.')
        ->and($leave->reviewed_by)->toBe($admin->id)
        ->and($employeeUser->notifications()->count())->toBeGreaterThan(0);
});
