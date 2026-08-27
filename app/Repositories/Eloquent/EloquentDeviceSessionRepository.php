<?php

namespace App\Repositories\Eloquent;

use App\Models\DeviceSession;
use App\Models\User;
use App\Repositories\Contracts\DeviceSessionRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentDeviceSessionRepository implements DeviceSessionRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): DeviceSession
    {
        $session = new DeviceSession;
        $session->forceFill($attributes);
        $session->save();

        return $session->refresh();
    }

    public function findForUser(User $user, string $id): ?DeviceSession
    {
        return DeviceSession::query()
            ->where('user_id', $user->id)
            ->whereKey($id)
            ->first();
    }

    public function findActiveByTokenId(string $tokenId): ?DeviceSession
    {
        return DeviceSession::query()
            ->where('token_id', $tokenId)
            ->whereNull('revoked_at')
            ->first();
    }

    public function revoke(DeviceSession $session): DeviceSession
    {
        $session->forceFill(['revoked_at' => now()])->save();

        return $session->refresh();
    }

    public function revokeAllForUser(User $user): void
    {
        DeviceSession::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(DeviceSession $session, array $attributes): DeviceSession
    {
        $session->forceFill($attributes)->save();

        return $session->refresh();
    }

    public function clearFcmToken(string $fcmToken): void
    {
        DeviceSession::query()
            ->where('fcm_token', $fcmToken)
            ->update(['fcm_token' => null]);
    }

    /**
     * @return Collection<int, DeviceSession>
     */
    public function activeForUser(User $user): Collection
    {
        return DeviceSession::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->latest()
            ->get();
    }
}
