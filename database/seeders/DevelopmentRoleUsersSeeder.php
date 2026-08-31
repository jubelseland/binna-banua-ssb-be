<?php

namespace Database\Seeders;

use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DevelopmentRoleUsersSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', 'development')->firstOrFail();

        $coach = $this->account(
            tenant: $tenant,
            roleCode: 'pelatih',
            name: 'Development Coach',
            username: 'dev-coach',
            email: env('SSB_DEV_COACH_EMAIL', 'dev-coach@ssb.test'),
            password: env('SSB_DEV_COACH_PASSWORD', 'password'),
        );

        $employee = Employee::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $coach->id],
            [
                'employee_number' => 'DEV-COACH-001',
                'full_name' => $coach->name,
                'employee_type' => 'coach',
                'employment_status' => 'active',
                'is_active' => true,
            ],
        );

        CoachProfile::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'employee_id' => $employee->id],
            [
                'specialization' => 'Youth Development',
                'license_number' => 'DEV-LIC-001',
            ],
        );

        $student = $this->account(
            tenant: $tenant,
            roleCode: 'siswa',
            name: 'Development Student',
            username: 'dev-student',
            email: env('SSB_DEV_STUDENT_EMAIL', 'dev-student@ssb.test'),
            password: env('SSB_DEV_STUDENT_PASSWORD', 'password'),
        );

        Student::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $student->id],
            [
                'player_number' => 'DEV-001',
                'name' => $student->name,
                'birth_date' => '2012-01-01',
                'gender' => 'male',
                'join_date' => now()->toDateString(),
                'registration_status' => 'accepted',
                'registration_submitted_at' => now(),
                'player_status' => 'active',
            ],
        );
    }

    private function account(
        Tenant $tenant,
        string $roleCode,
        string $name,
        string $username,
        string $email,
        string $password,
    ): User {
        $user = User::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'email' => $email],
            [
                'name' => $name,
                'username' => $username,
                'password' => Hash::make($password),
                'is_active' => true,
            ],
        );

        $role = Role::query()
            ->where('tenant_id', $tenant->id)
            ->where('code', $roleCode)
            ->firstOrFail();

        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user;
    }
}
