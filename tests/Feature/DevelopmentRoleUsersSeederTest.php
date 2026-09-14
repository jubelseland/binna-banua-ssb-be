<?php

use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\BootstrapTenantSeeder;
use Database\Seeders\DevelopmentRoleUsersSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Support\Facades\Hash;

test('development role seeder creates canonical coach and student accounts idempotently', function (): void {
    $this->seed([
        PermissionSeeder::class,
        BootstrapTenantSeeder::class,
        SystemRoleSeeder::class,
        DevelopmentRoleUsersSeeder::class,
    ]);

    $this->seed(DevelopmentRoleUsersSeeder::class);

    $coach = User::query()->where('email', env('SSB_DEV_COACH_EMAIL', 'dev-coach@ssb.test'))->firstOrFail();
    $student = User::query()->where('email', env('SSB_DEV_STUDENT_EMAIL', 'dev-student@ssb.test'))->firstOrFail();

    expect($coach->roleNames())->toBe(['pelatih'])
        ->and($student->roleNames())->toBe(['siswa'])
        ->and(Employee::query()->where('user_id', $coach->id)->count())->toBe(1)
        ->and(CoachProfile::query()->whereHas('employee', fn ($query) => $query->where('user_id', $coach->id))->count())->toBe(1)
        ->and(Student::query()->where('user_id', $student->id)->count())->toBe(1)
        ->and($student->username)->toMatch('/^development.student\d{5}$/')
        ->and(Hash::check('010112', $student->password))->toBeTrue()
        ->and(User::query()->where('email', env('SSB_DEV_COACH_EMAIL', 'dev-coach@ssb.test'))->count())->toBe(1)
        ->and(User::query()->where('email', env('SSB_DEV_STUDENT_EMAIL', 'dev-student@ssb.test'))->count())->toBe(1);
});
