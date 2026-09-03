<?php

namespace App\Actions\Employee;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CreateEmployeeWithAccount
{
    /** @param array<string, mixed> $data */
    public function __invoke(User $actor, array $data): Employee
    {
        $tenantId = $actor->tenant_id;

        if ($tenantId === null) {
            throw ValidationException::withMessages(['full_name' => 'Akun Anda belum memiliki tenant.']);
        }

        return DB::transaction(function () use ($actor, $tenantId, $data): Employee {
            $role = $this->resolveRole($actor, $data);
            $user = match ((string) ($data['account_mode'] ?? '')) {
                'assign' => $this->findExistingAccount($tenantId, $data),
                'create' => $this->createAccount($tenantId, $data),
                default => throw ValidationException::withMessages([
                    'account_mode' => 'Pilih apakah akan menghubungkan akun atau membuat akun baru.',
                ]),
            };

            $employee = app(EmployeeService::class)->create($actor, [
                'tenant_id' => $tenantId,
                'user_id' => $user->getKey(),
                'employee_number' => $this->nullableString($data['employee_number'] ?? null),
                'full_name' => trim((string) $data['full_name']),
                'phone' => $this->nullableString($data['phone'] ?? null),
                'address' => $this->nullableString($data['address'] ?? null),
                'birth_date' => $data['birth_date'] ?? null,
                'join_date' => $data['join_date'] ?? null,
                'employment_status' => $data['employment_status'] ?? 'active',
                'is_active' => ($data['employment_status'] ?? 'active') === 'active',
            ]);

            if ($employee->coachProfile !== null && $role->code !== 'pelatih') {
                throw ValidationException::withMessages([
                    'role_id' => 'Employee yang sudah memiliki Profil Coach harus tetap menggunakan role Pelatih.',
                ]);
            }

            $user->roles()->sync([$role->getKey()]);
            $user->forgetPermissionCache();

            return $employee->refresh()->load(['user', 'coachProfile']);
        });
    }

    /** @param array<string, mixed> $data */
    private function resolveRole(User $actor, array $data): Role
    {
        $roleId = $data['role_id'] ?? null;
        $roleName = trim((string) ($data['role_name'] ?? $data['peran'] ?? ''));

        $role = filled($roleId)
            ? Role::query()->where('tenant_id', $actor->tenant_id)->whereKey($roleId)->first()
            : null;

        if ($role === null && $roleName !== '') {
            $code = Str::slug($roleName, '_');
            $role = Role::query()
                ->where('tenant_id', $actor->tenant_id)
                ->where('code', $code)
                ->first();

            if ($role === null) {
                if (! $actor->hasRole('admin') && ! $actor->hasPermission('role.create')) {
                    throw ValidationException::withMessages(['role_name' => 'Anda tidak memiliki izin membuat role baru.']);
                }

                if (in_array($code, ['admin', 'siswa'], true) || $code === '') {
                    throw ValidationException::withMessages(['role_name' => 'Nama role pegawai tidak valid.']);
                }

                $role = Role::query()->create([
                    'tenant_id' => $actor->tenant_id,
                    'code' => $code,
                    'name' => $roleName,
                    'is_system' => false,
                ]);
            }
        }

        if (! $role instanceof Role || in_array($role->code, ['admin', 'siswa'], true)) {
            throw ValidationException::withMessages(['role_id' => 'Pilih role pegawai yang valid.']);
        }

        return $role;
    }

    /** @param array<string, mixed> $data */
    private function findExistingAccount(string $tenantId, array $data): User
    {
        $query = User::query()
            ->where('tenant_id', $tenantId)
            ->whereDoesntHave('student')
            ->whereNotExists(function (QueryBuilder $roleQuery) use ($tenantId): void {
                $roleQuery
                    ->selectRaw('1')
                    ->from('user_roles')
                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->whereColumn('user_roles.user_id', 'users.id')
                    ->where('roles.tenant_id', $tenantId)
                    ->where('roles.code', 'admin');
            })
            ->whereDoesntHave('employee');

        if (filled($data['user_id'] ?? null)) {
            $query->whereKey($data['user_id']);
        } elseif (filled($data['account_email'] ?? null)) {
            $query->where('email', $data['account_email']);
        } else {
            throw ValidationException::withMessages(['user_id' => 'Pilih akun pengguna yang sudah ada.']);
        }

        $user = $query->first();

        if (! $user instanceof User) {
            throw ValidationException::withMessages(['user_id' => 'Akun tidak tersedia atau sudah digunakan.']);
        }

        return $user;
    }

    /** @param array<string, mixed> $data */
    private function createAccount(string $tenantId, array $data): User
    {
        $email = trim((string) ($data['account_email'] ?? ''));
        $password = (string) ($data['account_password'] ?? '');

        if ($email === '') {
            throw ValidationException::withMessages(['account_email' => 'Email akun wajib diisi.']);
        }

        if ($password === '') {
            throw ValidationException::withMessages(['account_password' => 'Kata sandi akun wajib diisi.']);
        }

        if (User::query()->where('tenant_id', $tenantId)->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['account_email' => 'Email akun sudah digunakan.']);
        }

        return User::query()->create([
            'tenant_id' => $tenantId,
            'name' => trim((string) $data['full_name']),
            'username' => $this->uniqueUsername($tenantId, (string) $data['full_name']),
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);
    }

    private function uniqueUsername(string $tenantId, string $name): string
    {
        $base = Str::slug($name, '-');
        $base = $base !== '' ? $base : 'employee';
        $username = $base;
        $suffix = 2;

        while (User::query()->where('tenant_id', $tenantId)->where('username', $username)->exists()) {
            $username = $base . '-' . $suffix;
            $suffix++;
        }

        return $username;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return filled($value) ? (string) $value : null;
    }
}
