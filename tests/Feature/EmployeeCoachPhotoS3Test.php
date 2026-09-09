<?php

use App\Models\CoachProfile;
use App\Models\Employee;
use Illuminate\Support\Facades\Storage;

test('replacing employee and coach photos deletes the old s3 files', function (): void {
    Storage::fake('s3');
    $oldEmployeePath = 'employees/photos/old-employee.webp';
    $oldCoachPath = 'coaches/photos/old-coach.webp';
    Storage::disk('s3')->put($oldEmployeePath, 'old employee');
    Storage::disk('s3')->put($oldCoachPath, 'old coach');
    $employee = Employee::factory()->create(['photo_path' => $oldEmployeePath]);
    $coach = CoachProfile::factory()->create([
        'tenant_id' => $employee->tenant_id,
        'photo_path' => $oldCoachPath,
    ]);

    $employee->update(['photo_path' => 'employees/photos/new-employee.webp']);
    $coach->update(['photo_path' => 'coaches/photos/new-coach.webp']);

    Storage::disk('s3')->assertMissing($oldEmployeePath);
    Storage::disk('s3')->assertMissing($oldCoachPath);
});

test('deleting employee or coach deletes its photo from s3', function (): void {
    Storage::fake('s3');
    $employeePath = 'employees/photos/employee.webp';
    $coachPath = 'coaches/photos/coach.webp';
    Storage::disk('s3')->put($employeePath, 'employee');
    Storage::disk('s3')->put($coachPath, 'coach');
    $employee = Employee::factory()->create(['photo_path' => $employeePath]);
    $coach = CoachProfile::factory()->create(['photo_path' => $coachPath]);

    $employee->delete();
    $coach->delete();

    Storage::disk('s3')->assertMissing($employeePath);
    Storage::disk('s3')->assertMissing($coachPath);
});

test('employee with related records reports that it should be deactivated', function (): void {
    $employee = Employee::factory()->create();
    CoachProfile::factory()->create(['employee_id' => $employee->getKey(), 'tenant_id' => $employee->tenant_id]);

    expect($employee->hasRelatedRecords())->toBeTrue()
        ->and($employee->deletionRestrictionMessage())->toContain('nonaktifkan');
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
