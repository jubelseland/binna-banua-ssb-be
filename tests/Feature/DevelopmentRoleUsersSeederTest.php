<?php

use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\BootstrapTenantSeeder;
use Database\Seeders\DevelopmentRoleUsersSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;

test('development role seeder creates canonical coach and student accounts idempotently', function (): void {
    $this->seed([
        PermissionSeeder::class,
        BootstrapTenantSeeder::class,
        SystemRoleSeeder::class,
        DevelopmentRoleUsersSeeder::class,
    ]);

    $this->seed(DevelopmentRoleUsersSeeder::class);

    $coach = User::query()->where('username', 'dev-coach')->firstOrFail();
    $student = User::query()->where('username', 'dev-student')->firstOrFail();

    expect($coach->roleNames())->toBe(['pelatih'])
        ->and($student->roleNames())->toBe(['siswa'])
        ->and(Employee::query()->where('user_id', $coach->id)->count())->toBe(1)
        ->and(CoachProfile::query()->whereHas('employee', fn ($query) => $query->where('user_id', $coach->id))->count())->toBe(1)
        ->and(Student::query()->where('user_id', $student->id)->count())->toBe(1)
        ->and(User::query()->where('username', 'dev-coach')->count())->toBe(1)
        ->and(User::query()->where('username', 'dev-student')->count())->toBe(1);
});
