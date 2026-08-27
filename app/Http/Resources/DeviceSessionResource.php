<?php

namespace App\Http\Resources;

use App\Models\DeviceSession;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DeviceSession
 */
class DeviceSessionResource extends JsonResource
{
    public function __construct(
        DeviceSession $resource,
        private readonly ?string $currentTokenId = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'device_name' => $this->device_name,
            'platform' => $this->platform,
            'last_used_at' => $this->formatTimestamp($this->last_used_at),
            'is_current' => $this->currentTokenId !== null && $this->token_id === $this->currentTokenId,
            'has_fcm' => $this->fcm_token !== null && $this->fcm_token !== '',
        ];
    }

    private function formatTimestamp(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }

        return (string) $value;
    }
}
