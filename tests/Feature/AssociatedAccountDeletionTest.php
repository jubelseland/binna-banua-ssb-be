<?php

use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\Notification;
use App\Models\Student;
use App\Models\User;

test('deleting a student also deletes its associated user account', function (): void {
    $user = User::factory()->create();
    $student = Student::factory()->create([
        'tenant_id' => $user->tenant_id,
        'user_id' => $user->getKey(),
    ]);
    $notification = Notification::factory()->create([
        'tenant_id' => $user->tenant_id,
        'user_id' => $user->getKey(),
    ]);

    $student->delete();

    $this->assertModelMissing($student);
    $this->assertModelMissing($user);
    $this->assertModelMissing($notification);
});

test('deleting an employee also deletes its associated user account', function (): void {
    $user = User::factory()->create();
    $employee = Employee::factory()->create([
        'tenant_id' => $user->tenant_id,
        'user_id' => $user->getKey(),
    ]);
    $coachProfile = CoachProfile::factory()->create([
        'tenant_id' => $employee->tenant_id,
        'employee_id' => $employee->getKey(),
    ]);
    $notification = Notification::factory()->create([
        'tenant_id' => $user->tenant_id,
        'user_id' => $user->getKey(),
    ]);

    $employee->delete();

    $this->assertModelMissing($employee);
    $this->assertModelMissing($coachProfile);
    $this->assertModelMissing($user);
    $this->assertModelMissing($notification);
});
