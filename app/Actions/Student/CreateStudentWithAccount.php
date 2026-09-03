<?php

namespace App\Actions\Student;

use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CreateStudentWithAccount
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(User $actor, array $data): Student
    {
        $tenantId = $actor->tenant_id;

        if ($tenantId === null) {
            throw ValidationException::withMessages(['name' => 'Akun Anda belum memiliki tenant.']);
        }

        return DB::transaction(function () use ($tenantId, $data): Student {
            $this->ensureUniqueIdentifiers($tenantId, $data);

            $accountMode = (string) ($data['account_mode'] ?? 'none');
            $user = match ($accountMode) {
                'assign' => $this->findExistingAccount($tenantId, $data),
                'create' => $this->createAccount($tenantId, $data),
                'none' => null,
                default => throw ValidationException::withMessages([
                    'account_mode' => 'Pilihan akun tidak valid.',
                ]),
            };

            $student = Student::query()->create([
                'tenant_id' => $tenantId,
                'user_id' => $user?->getKey(),
                'nik' => $this->nullableString($data['nik'] ?? null),
                'nisn' => $this->nullableString($data['nisn'] ?? null),
                'name' => trim((string) $data['name']),
                'birth_date' => $data['birth_date'] ?? null,
                'gender' => $data['gender'] ?? null,
                'address' => $this->nullableString($data['address'] ?? null),
                'photo_path' => $data['photo_path'] ?? null,
                'join_date' => $data['join_date'] ?? null,
                'registration_status' => $data['registration_status'] ?? 'submitted',
                'registration_submitted_at' => ($data['registration_status'] ?? 'submitted') === 'submitted' ? now() : null,
                'registration_notes' => $this->nullableString($data['registration_notes'] ?? null),
                'player_status' => $data['player_status'] ?? 'pending',
            ]);

            return $student->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function findExistingAccount(string $tenantId, array $data): User
    {
        $query = User::query()
            ->where('tenant_id', $tenantId)
            ->whereDoesntHave('employee')
            ->whereDoesntHave('student')
            ->whereNotExists(function (QueryBuilder $roleQuery) use ($tenantId): void {
                $roleQuery
                    ->selectRaw('1')
                    ->from('user_roles')
                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->whereColumn('user_roles.user_id', 'users.id')
                    ->where('roles.tenant_id', $tenantId)
                    ->where('roles.code', 'admin');
            });

        $userId = $data['user_id'] ?? null;
        $email = $data['account_email'] ?? null;

        if (filled($userId)) {
            $query->whereKey($userId);
        } elseif (filled($email)) {
            $query->where('email', $email);
        } else {
            throw ValidationException::withMessages([
                'user_id' => 'Pilih akun siswa yang sudah ada.',
            ]);
        }

        $user = $query->first();

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'user_id' => 'Akun yang dipilih tidak tersedia atau sudah terhubung ke siswa lain.',
            ]);
        }

        $user->roles()->syncWithoutDetaching([$this->studentRole($tenantId)->getKey()]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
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

        $role = $this->studentRole($tenantId);

        $user = User::query()->create([
            'tenant_id' => $tenantId,
            'name' => trim((string) $data['name']),
            'username' => $this->uniqueUsername($tenantId, (string) $data['name']),
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);

        $user->roles()->syncWithoutDetaching([$role->getKey()]);

        return $user;
    }

    private function studentRole(string $tenantId): Role
    {
        $role = Role::query()
            ->where('tenant_id', $tenantId)
            ->where('code', 'siswa')
            ->first();

        if (! $role instanceof Role) {
            throw ValidationException::withMessages(['account_mode' => 'Role siswa belum tersedia.']);
        }

        return $role;
    }

    private function uniqueUsername(string $tenantId, string $name): string
    {
        $base = Str::slug($name, '-');
        $base = $base !== '' ? $base : 'student';
        $username = $base;
        $suffix = 2;

        while (User::query()->where('tenant_id', $tenantId)->where('username', $username)->exists()) {
            $username = $base . '-' . $suffix;
            $suffix++;
        }

        return $username;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureUniqueIdentifiers(string $tenantId, array $data): void
    {
        $nik = $this->nullableString($data['nik'] ?? null);
        $nisn = $this->nullableString($data['nisn'] ?? null);

        $errors = [];

        if ($nik !== null && Student::query()
            ->where('tenant_id', $tenantId)
            ->where('nik', $nik)
            ->exists()) {
            $errors['nik'] = 'NIK sudah digunakan oleh siswa lain.';
        }

        if ($nisn !== null && Student::query()
            ->where('tenant_id', $tenantId)
            ->where('nisn', $nisn)
            ->exists()) {
            $errors['nisn'] = 'NISN sudah digunakan oleh siswa lain.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function nullableString(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return filled($value) ? (string) $value : null;
    }
}
