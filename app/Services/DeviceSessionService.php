<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\DeviceSession;
use App\Models\User;
use App\Repositories\Contracts\DeviceSessionRepositoryInterface;
use Illuminate\Support\Collection;

class DeviceSessionService
{
    public function __construct(
        private DeviceSessionRepositoryInterface $sessions,
    ) {}

    public function start(User $user, string $tokenId, string $deviceName, ?string $platform): DeviceSession
    {
        return $this->sessions->create([
            'user_id' => $user->id,
            'token_id' => $tokenId,
            'device_name' => $deviceName,
            'platform' => $platform,
            'last_used_at' => now(),
        ]);
    }

    public function findActiveByTokenId(User $user, ?string $tokenId): ?DeviceSession
    {
        if ($tokenId === null) {
            return null;
        }

        $session = $this->sessions->findActiveByTokenId($tokenId);

        if ($session === null || $session->user_id !== $user->id) {
            return null;
        }

        return $this->sessions->update($session, ['last_used_at' => now()]);
    }

    public function logoutCurrent(User $user, ?string $tokenId): void
    {
        if ($tokenId === null) {
            return;
        }

        $user->tokens()->whereKey($tokenId)->delete();

        $session = $this->sessions->findActiveByTokenId($tokenId);

        if ($session !== null && $session->user_id === $user->id) {
            $this->sessions->revoke($session);
        }
    }

    public function logoutAll(User $user): void
    {
        $user->tokens()->delete();
        $this->sessions->revokeAllForUser($user);
    }

    public function revokeForUser(User $user, string $deviceId): DeviceSession
    {
        $session = $this->sessions->findForUser($user, $deviceId);

        if ($session === null) {
            throw new ApiException(
                errorCode: 'RESOURCE_NOT_FOUND',
                message: 'Sesi perangkat tidak ditemukan',
                status: 404,
            );
        }

        if ($session->revoked_at !== null) {
            throw new ApiException(
                errorCode: 'CONFLICT_STATE',
                message: 'Sesi perangkat sudah dicabut',
                status: 409,
            );
        }

        $user->tokens()->whereKey($session->token_id)->delete();

        return $this->sessions->revoke($session);
    }

    /**
     * @return Collection<int, DeviceSession>
     */
    public function listActive(User $user): Collection
    {
        return $this->sessions->activeForUser($user);
    }

    public function requireCurrent(User $user, ?string $tokenId): DeviceSession
    {
        $session = $this->findActiveByTokenId($user, $tokenId);

        if ($session === null) {
            throw new ApiException(
                errorCode: 'RESOURCE_NOT_FOUND',
                message: 'Sesi perangkat tidak ditemukan',
                status: 404,
            );
        }

        return $session;
    }

    public function registerFcmToken(DeviceSession $session, string $fcmToken): DeviceSession
    {
        $this->sessions->clearFcmToken($fcmToken);

        return $this->sessions->update($session, ['fcm_token' => $fcmToken]);
    }

    public function clearFcmToken(DeviceSession $session): DeviceSession
    {
        return $this->sessions->update($session, ['fcm_token' => null]);
    }
}
