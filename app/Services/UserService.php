<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(
        private UserRepositoryInterface $users,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureAdmin($user);

        return $this->users->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-created_at'),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $user, array $attributes): User
    {
        $this->ensureAdmin($user);

        $attributes['tenant_id'] = $user->tenant_id;
        $attributes['password'] = Hash::make((string) $attributes['password']);
        $attributes['is_active'] ??= true;
        unset($attributes['password_confirmation']);

        return $this->users->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, string $id, array $attributes): User
    {
        $this->ensureAdmin($user);
        $managedUser = $this->findOrFail($user, $id);

        if (array_key_exists('password', $attributes)) {
            $attributes['password'] = $attributes['password'] === null
                ? $managedUser->password
                : Hash::make((string) $attributes['password']);
        }

        unset($attributes['password_confirmation']);

        return $this->users->update($managedUser, $attributes);
    }

    public function deactivate(User $user, string $id): User
    {
        $this->ensureAdmin($user);
        $managedUser = $this->findOrFail($user, $id);
        $managedUser = $this->users->update($managedUser, ['is_active' => false]);
        $managedUser->tokens()->delete();

        return $managedUser;
    }

    private function findOrFail(User $user, string $id): User
    {
        $managedUser = $this->users->findByTenant($user, $id);

        if ($managedUser === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'User tidak ditemukan', 404);
        }

        return $managedUser;
    }

    private function ensureAdmin(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }

        if ($user->role !== UserRole::Admin) {
            throw new ApiException('FORBIDDEN_ROLE', 'Hanya admin yang dapat mengelola user', 403);
        }
    }
}
