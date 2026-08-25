<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\Coach;
use App\Models\User;
use App\Repositories\Contracts\CoachRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CoachService
{
    public function __construct(
        private CoachRepositoryInterface $coaches,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Coach>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureAdmin($user);

        return $this->coaches->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-created_at'),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $user, array $attributes): Coach
    {
        $this->ensureAdmin($user);

        return $this->coaches->create([
            ...$attributes,
            'tenant_id' => $user->tenant_id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, string $id, array $attributes): Coach
    {
        $this->ensureAdmin($user);
        $coach = $this->coaches->findByTenant($user, $id);

        if ($coach === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Pelatih tidak ditemukan', 404);
        }

        return $this->coaches->update($coach, $attributes);
    }

    private function ensureAdmin(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }

        if ($user->role !== UserRole::Admin) {
            throw new ApiException('FORBIDDEN_ROLE', 'Hanya admin yang dapat mengelola pelatih', 403);
        }
    }
}
