<?php

namespace App\Repositories\Contracts;

use App\Models\DeviceSession;
use App\Models\User;
use Illuminate\Support\Collection;

interface DeviceSessionRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): DeviceSession;

    public function findForUser(User $user, string $id): ?DeviceSession;

    public function findActiveByTokenId(string $tokenId): ?DeviceSession;

    public function revoke(DeviceSession $session): DeviceSession;

    public function revokeAllForUser(User $user): void;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(DeviceSession $session, array $attributes): DeviceSession;

    public function clearFcmToken(string $fcmToken): void;

    /**
     * @return Collection<int, DeviceSession>
     */
    public function activeForUser(User $user): Collection;
}
