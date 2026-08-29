<?php

namespace App\Repositories\Contracts;

use App\Models\PlayerRegistration;
use App\Models\RegistrationDocument;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PlayerRegistrationRepositoryInterface
{
    public function publicTenant(): ?Tenant;

    /** @param array<string, mixed> $filters */
    public function paginateForTenant(User $user, array $filters, int $perPage): LengthAwarePaginator;

    public function findByTenant(User $user, string $id): ?PlayerRegistration;

    public function findPublic(string $registrationNumber, string $tokenHash): ?PlayerRegistration;

    public function create(array $attributes): PlayerRegistration;

    /** @param array<string, mixed> $attributes */
    public function update(PlayerRegistration $registration, array $attributes): PlayerRegistration;

    /** @param array<string, mixed> $attributes */
    public function createDocument(array $attributes): RegistrationDocument;

    public function findDocumentForTenant(User $user, string $registrationId, string $documentId): ?RegistrationDocument;
}
