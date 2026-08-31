<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DevelopmentAdminSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
        $email = env('SSB_DEV_ADMIN_EMAIL');
        $password = env('SSB_DEV_ADMIN_PASSWORD');

        $admin = User::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'email' => $email],
            [
                'name' => 'Development Administrator',
                'username' => 'dev-admin',
                'password' => Hash::make($password),
                'is_active' => true,
            ],
        );

        $adminRole = Role::query()->where('tenant_id', $tenant->id)->where('code', 'admin')->firstOrFail();
        $admin->roles()->syncWithoutDetaching([$adminRole->id]);
    }
}
