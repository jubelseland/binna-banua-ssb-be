<?php

namespace Database\Seeders;

use App\Identity\IdentityCatalog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class IdentitySeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPermissions();

        Tenant::query()->each(function (Tenant $tenant): void {
            $this->seedRolesForTenant($tenant);
        });
    }

    public function seedPermissions(): void
    {
        foreach (IdentityCatalog::permissions() as $name) {
            Permission::query()->firstOrCreate(['name' => $name]);
        }
    }

    public function seedRolesForTenant(Tenant $tenant): void
    {
        $this->seedPermissions();

        $permissions = Permission::query()
            ->whereIn('name', IdentityCatalog::permissions())
            ->get()
            ->keyBy('name');

        foreach (IdentityCatalog::roles() as $roleName) {
            $role = Role::query()->firstOrCreate([
                'tenant_id' => $tenant->id,
                'name' => $roleName,
            ]);

            $permissionIds = collect(IdentityCatalog::permissionsForRole($roleName))
                ->map(fn (string $name): ?string => $permissions->get($name)?->id)
                ->filter()
                ->values()
                ->all();

            $role->permissions()->sync($permissionIds);
        }
    }

    public function assignRole(User $user, string $roleName): Role
    {
        if ($user->tenant_id === null) {
            throw new InvalidArgumentException('User must belong to a tenant before assigning a role.');
        }

        $tenant = $user->tenant ?? Tenant::query()->findOrFail($user->tenant_id);
        $this->seedRolesForTenant($tenant);

        $role = Role::query()
            ->where('tenant_id', $tenant->id)
            ->where('name', $roleName)
            ->firstOrFail();

        $user->roles()->syncWithoutDetaching([$role->id]);

        return $role;
    }
}
