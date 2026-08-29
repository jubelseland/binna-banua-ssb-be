<?php

namespace App\Repositories\Eloquent;

use App\Models\PlayerRegistration;
use App\Models\RegistrationDocument;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\PlayerRegistrationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentPlayerRegistrationRepository implements PlayerRegistrationRepositoryInterface
{
    public function publicTenant(): ?Tenant
    {
        return Tenant::query()
            ->where('status', 'active')
            ->orderByDesc('is_public')
            ->orderBy('created_at')
            ->first();
    }

    public function paginateForTenant(User $user, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = PlayerRegistration::query()
            ->where('tenant_id', $user->tenant_id)
            ->with(['ageGroup', 'documents', 'statusHistories', 'student']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($builder) use ($search): void {
                $builder->where('registration_number', 'like', $search)
                    ->orWhere('player_name', 'like', $search)
                    ->orWhere('guardian_name', 'like', $search);
            });
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    public function findByTenant(User $user, string $id): ?PlayerRegistration
    {
        return PlayerRegistration::query()
            ->where('tenant_id', $user->tenant_id)
            ->whereKey($id)
            ->with(['ageGroup', 'documents', 'statusHistories.changer', 'student.user', 'student.guardians'])
            ->first();
    }

    public function findPublic(string $registrationNumber, string $tokenHash): ?PlayerRegistration
    {
        return PlayerRegistration::query()
            ->where('registration_number', $registrationNumber)
            ->where('status_token_hash', $tokenHash)
            ->with(['ageGroup', 'documents', 'statusHistories'])
            ->first();
    }

    public function create(array $attributes): PlayerRegistration
    {
        return PlayerRegistration::query()->create($attributes);
    }

    public function update(PlayerRegistration $registration, array $attributes): PlayerRegistration
    {
        $registration->update($attributes);

        return $registration->refresh();
    }

    public function createDocument(array $attributes): RegistrationDocument
    {
        return RegistrationDocument::query()->create($attributes);
    }

    public function findDocumentForTenant(User $user, string $registrationId, string $documentId): ?RegistrationDocument
    {
        return RegistrationDocument::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('player_registration_id', $registrationId)
            ->whereKey($documentId)
            ->first();
    }
}
