<?php

namespace App\Services;

use App\Enums\PhoneClaimStatus;
use App\Exceptions\PhoneNumberValidationException;
use App\Models\Employee;
use App\Models\IdentityPhone;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;

class PhoneNumberUniqueness
{
    public function __construct(private readonly PhoneNumberNormalizer $normalizer) {}

    public function hasConflict(string $phone, string | int | null $tenantId, ?Model $record = null): bool
    {
        $normalizedPhone = $this->normalize($phone);

        if ($normalizedPhone === null) {
            return false;
        }

        $recordIdentityId = $record?->getAttribute('canonical_identity_id');

        foreach (IdentityPhone::query()->where('phone_e164', $normalizedPhone)->get(['canonical_identity_id', 'claim_status']) as $claim) {
            $isOwnActiveClaim = $recordIdentityId !== null
                && (string) $claim->canonical_identity_id === (string) $recordIdentityId
                && $claim->claim_status !== PhoneClaimStatus::Released;

            if (! $isOwnActiveClaim) {
                return true;
            }
        }

        if ($tenantId === null) {
            return false;
        }

        foreach ([Student::class, Employee::class] as $modelClass) {
            $existingRecords = $modelClass::query()
                ->where('tenant_id', $tenantId)
                ->whereNotNull('phone')
                ->get(['id', 'tenant_id', 'user_id', 'canonical_identity_id', 'phone']);

            foreach ($existingRecords as $existingRecord) {
                if ($this->isSameIdentity($existingRecord, $record)) {
                    continue;
                }

                if ($this->normalize((string) $existingRecord->phone) === $normalizedPhone) {
                    return true;
                }
            }
        }

        return false;
    }

    private function normalize(string $phone): ?string
    {
        try {
            $region = str_starts_with(trim($phone), '+')
                ? null
                : config('phone_registry.default_region');

            return $this->normalizer->normalize($phone, $region);
        } catch (PhoneNumberValidationException) {
            return null;
        }
    }

    private function isSameIdentity(Model $candidate, ?Model $record): bool
    {
        if ($record === null) {
            return false;
        }

        if ($candidate::class === $record::class && (string) $candidate->getKey() === (string) $record->getKey()) {
            return true;
        }

        $candidateIdentityId = $candidate->getAttribute('canonical_identity_id');
        $recordIdentityId = $record->getAttribute('canonical_identity_id');

        if ($candidateIdentityId !== null && $recordIdentityId !== null) {
            return (string) $candidateIdentityId === (string) $recordIdentityId;
        }

        $candidateUserId = $candidate->getAttribute('user_id');
        $recordUserId = $record->getAttribute('user_id');

        return $candidateUserId !== null
            && $recordUserId !== null
            && (string) $candidateUserId === (string) $recordUserId;
    }
}
