<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\Batch;
use App\Models\User;
use App\Repositories\Contracts\BatchRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BatchService
{
    public function __construct(
        private BatchRepositoryInterface $batches,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Batch>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureAdmin($user);

        return $this->batches->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-created_at'),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $user, array $attributes): Batch
    {
        $this->ensureAdmin($user);

        return $this->batches->create([
            ...$attributes,
            'tenant_id' => $user->tenant_id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, string $id, array $attributes): Batch
    {
        $this->ensureAdmin($user);
        $batch = $this->batches->findByTenant($user, $id);

        if ($batch === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Kelompok latihan tidak ditemukan', 404);
        }

        return $this->batches->update($batch, $attributes);
    }

    private function ensureAdmin(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }

        if ($user->role !== UserRole::Admin) {
            throw new ApiException('FORBIDDEN_ROLE', 'Hanya admin yang dapat mengelola kelompok latihan', 403);
        }
    }
}
