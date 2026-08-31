<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\Crypt;
use Throwable;

final class AttendanceQrService
{
    public function issue(TrainingSession $session): string
    {
        return Crypt::encryptString(json_encode([
            'tenant_id' => $session->tenant_id,
            'training_session_id' => $session->id,
            'team_id' => $session->squad_id ?: $session->tournament_team_id,
            'expires_at' => now()->addSeconds(60)->timestamp,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>
     */
    public function verify(string $token): array
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new ApiException('QR_TOKEN_INVALID', 'QR attendance tidak valid', 422);
        }

        if (! is_array($payload) || ! isset($payload['tenant_id'], $payload['training_session_id'], $payload['team_id'], $payload['expires_at'])) {
            throw new ApiException('QR_TOKEN_INVALID', 'QR attendance tidak valid', 422);
        }

        if ($payload['expires_at'] < now()->timestamp) {
            throw new ApiException('QR_TOKEN_EXPIRED', 'QR attendance sudah kedaluwarsa', 422);
        }

        return $payload;
    }
}
