<?php

namespace Database\Seeders;

use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DevelopmentSecondTenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->updateOrCreate(
            ['slug' => env('SSB_DEV_SECOND_TENANT_SLUG', 'development-alt')],
            [
                'name' => env('SSB_DEV_SECOND_TENANT_NAME', 'Development Tenant 2'),
                'address' => null,
                'phone' => null,
                'email' => null,
                'logo_path' => null,
                'status' => 'active',
            ],
        );

        $adminRole = $this->role($tenant, 'admin', 'Super Admin');
        $permissions = Permission::query()->get()->keyBy('code');
        $adminRole->permissions()->sync($permissions->pluck('id')->all());

        $coachRole = $this->role($tenant, 'pelatih', 'Pelatih');
        $coachRole->permissions()->sync(collect(PermissionCatalog::coachBaseline())
            ->map(fn (string $code): ?string => $permissions->get($code)?->id)
            ->filter()
            ->all());

        $studentRole = $this->role($tenant, 'siswa', 'Siswa');
        $studentRole->permissions()->sync([]);

        $officialRole = $this->role($tenant, 'official', 'Official', false);
        $officialRole->permissions()->sync(Permission::query()
            ->whereIn('module', PermissionCatalog::coachDashboardModules())
            ->pluck('id')
            ->all());

        $admin = $this->account(
            tenant: $tenant,
            role: $adminRole,
            email: env('SSB_DEV_SECOND_ADMIN_EMAIL', 'binnabanua@ssb.com'),
            password: env('SSB_DEV_SECOND_ADMIN_PASSWORD', 'password'),
            legacyEmails: [
                env('SSB_DEV_SECOND_ADMIN_LEGACY_EMAIL', 'demo-alt@ssb.test'),
                'binnabanua@gmail.com',
            ],
        );

        $coach = $this->account(
            tenant: $tenant,
            role: $coachRole,
            email: env('SSB_DEV_SECOND_COACH_EMAIL', 'budi.santoso@ssb.com'),
            password: env('SSB_DEV_SECOND_COACH_PASSWORD', 'password'),
            legacyEmails: ['budi.santoso@ssb.test'],
        );

        $employee = Employee::query()->updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'user_id' => $coach->id,
            ],
            [
                'employee_number' => 'ALT-COACH-001',
                'nik' => '3273011505880001',
                'full_name' => 'Budi Santoso',
                'phone' => '081298765432',
                'address' => 'Jl. Cempaka No. 18, Sukasari, Kota Bandung',
                'birth_date' => '1988-05-15',
                'birth_place' => 'Bandung',
                'gender' => 'male',
                'religion' => 'islam',
                'join_date' => '2024-01-08',
                'employment_status' => 'active',
                'is_active' => true,
            ],
        );

        CoachProfile::query()->updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'employee_id' => $employee->id,
            ],
            [
                'license_number' => 'KTA-PSSI-ALT-001',
            ],
        );

        $student = $this->account(
            tenant: $tenant,
            role: $studentRole,
            email: env('SSB_DEV_SECOND_STUDENT_EMAIL', 'raka.aditya@ssb.com'),
            password: env('SSB_DEV_SECOND_STUDENT_PASSWORD', 'password'),
            legacyEmails: ['raka.aditya@ssb.test'],
        );

        Student::query()->updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'user_id' => $student->id,
            ],
            [
                'nik' => '3273011704130002',
                'nisn' => '0134567890',
                'name' => 'Raka Aditya Pratama',
                'birth_date' => '2013-04-17',
                'birth_place' => 'Bandung',
                'religion' => 'islam',
                'gender' => 'male',
                'address' => 'Jl. Melati No. 7, Sukajadi, Kota Bandung',
                'phone' => '081234567890',
                'join_date' => '2025-07-15',
                'registration_status' => 'accepted',
                'registration_submitted_at' => now(),
                'registration_reviewed_at' => now(),
                'registration_reviewed_by' => $admin->id,
                'registration_notes' => 'Akun demo tenant development-alt.',
                'player_status' => 'active',
            ],
        );

        $official = $this->account(
            tenant: $tenant,
            role: $officialRole,
            email: env('SSB_DEV_SECOND_OFFICIAL_EMAIL', 'official@ssb.com'),
            password: env('SSB_DEV_SECOND_OFFICIAL_PASSWORD', 'password'),
        );

        Employee::query()->updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'user_id' => $official->id,
            ],
            [
                'employee_number' => 'ALT-OFFICIAL-001',
                'nik' => '3273012107900003',
                'full_name' => 'Siti Rahmawati',
                'phone' => '081398765432',
                'address' => 'Jl. Anggrek No. 12, Coblong, Kota Bandung',
                'birth_date' => '1990-07-21',
                'birth_place' => 'Bandung',
                'gender' => 'female',
                'religion' => 'islam',
                'join_date' => '2024-03-04',
                'employment_status' => 'active',
                'is_active' => true,
            ],
        );
    }

    private function role(Tenant $tenant, string $code, string $name, bool $isSystem = true): Role
    {
        return Role::query()->updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'code' => $code,
            ],
            [
                'name' => $name,
                'is_system' => $isSystem,
            ],
        );
    }

    private function account(
        Tenant $tenant,
        Role $role,
        string $email,
        string $password,
        array $legacyEmails = [],
    ): User {
        $user = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('email', $email)
            ->first();

        foreach ($legacyEmails as $legacyEmail) {
            if ($user instanceof User) {
                break;
            }

            $user = User::query()
                ->where('tenant_id', $tenant->id)
                ->where('email', $legacyEmail)
                ->first();
        }

        $user ??= new User(['tenant_id' => $tenant->id]);
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->is_active = true;
        $user->save();

        $user->roles()->sync([$role->id]);

        return $user;
    }
}
