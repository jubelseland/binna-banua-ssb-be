<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\CoachProfile;
use App\Models\CoachSquadAssignment;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\User;
use App\Repositories\Contracts\CoachSquadAssignmentRepositoryInterface;
use App\Repositories\Contracts\SquadMembershipRepositoryInterface;
use App\Repositories\Contracts\SquadRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SquadMembershipService
{
    public function __construct(
        private SquadMembershipRepositoryInterface $memberships,
        private SquadRepositoryInterface $squads,
        private CoachSquadAssignmentRepositoryInterface $assignments,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, StudentSquadMembership>
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensureManage($user);

        return $this->memberships->paginateForTenant(
            $user,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-starts_at'),
        );
    }

    public function find(User $user, string $id): StudentSquadMembership
    {
        $this->ensureManage($user);
        $membership = $this->memberships->findByTenant($user, $id);

        if ($membership === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Membership squad tidak ditemukan', 404);
        }

        return $membership;
    }

    /**
     * Move a student into a squad while keeping the previous membership as history.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function assign(User $user, Student $student, Squad $squad, array $attributes): StudentSquadMembership
    {
        $this->ensureManage($user);
        $this->ensureCapacity($squad);

        $startsAt = Carbon::parse($attributes['starts_at'] ?? now()->toDateString());

        return DB::transaction(function () use ($student, $squad, $startsAt, $attributes): StudentSquadMembership {
            $active = $this->memberships->activeForStudent($student);

            if ($active !== null) {
                if ((string) $active->squad_id === (string) $squad->getKey()) {
                    throw new ApiException('MEMBERSHIP_ALREADY_ACTIVE', 'Siswa sudah aktif di squad ini', 409);
                }

                $this->memberships->update($active, [
                    'ends_at' => $startsAt->toDateString(),
                    'status' => StudentSquadMembership::STATUS_TRANSFERRED,
                ]);
            }

            return $this->memberships->create([
                'tenant_id' => $squad->tenant_id,
                'student_id' => $student->getKey(),
                'squad_id' => $squad->getKey(),
                'starts_at' => $startsAt->toDateString(),
                'status' => StudentSquadMembership::STATUS_ACTIVE,
                'notes' => $attributes['notes'] ?? null,
            ]);
        });
    }

    /** @param array<string, mixed> $attributes */
    public function update(User $user, string $id, array $attributes): StudentSquadMembership
    {
        $membership = $this->find($user, $id);

        if ($membership->status !== StudentSquadMembership::STATUS_ACTIVE && isset($attributes['status']) && $attributes['status'] === StudentSquadMembership::STATUS_ACTIVE) {
            throw new ApiException('MEMBERSHIP_ALREADY_CLOSED', 'Membership yang sudah ditutup tidak dapat diaktifkan kembali', 409);
        }

        if (isset($attributes['ends_at']) && Carbon::parse($attributes['ends_at'])->lt($membership->starts_at)) {
            throw new ApiException('MEMBERSHIP_INVALID_RANGE', 'Tanggal selesai tidak boleh mendahului tanggal mulai', 422);
        }

        if (isset($attributes['ends_at']) && ! isset($attributes['status'])) {
            $attributes['status'] = StudentSquadMembership::STATUS_ENDED;
        }

        return $this->memberships->update($membership, $attributes);
    }

    /** @param array<string, mixed> $attributes */
    public function assignCoach(User $user, array $attributes): CoachSquadAssignment
    {
        $this->ensureManage($user);

        $squad = Squad::query()->whereKey($attributes['squad_id'])->first();

        if ($squad === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Squad tidak ditemukan', 404);
        }

        $coachProfile = CoachProfile::query()->whereKey($attributes['coach_profile_id'])->first();

        if ($coachProfile === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Profil pelatih tidak ditemukan', 404);
        }

        if ($this->assignments->activeAssignmentFor((string) $squad->getKey(), (string) $coachProfile->getKey()) !== null) {
            throw new ApiException('COACH_ALREADY_ASSIGNED', 'Pelatih ini sudah aktif pada squad tersebut', 409);
        }

        if ($attributes['assignment_type'] === CoachSquadAssignment::TYPE_HEAD
            && $this->assignments->activeHeadCoach((string) $squad->getKey()) !== null) {
            throw new ApiException('HEAD_COACH_EXISTS', 'Squad ini sudah memiliki pelatih utama aktif', 409);
        }

        return $this->assignments->create([
            'tenant_id' => $squad->tenant_id,
            'squad_id' => $squad->getKey(),
            'coach_profile_id' => $coachProfile->getKey(),
            'assignment_type' => $attributes['assignment_type'],
            'starts_at' => $attributes['starts_at'] ?? now()->toDateString(),
            'ends_at' => $attributes['ends_at'] ?? null,
        ]);
    }

    private function ensureCapacity(Squad $squad): void
    {
        if ($squad->capacity !== null && $this->squads->activeMemberCount($squad) >= $squad->capacity) {
            throw new ApiException('SQUAD_CAPACITY_FULL', 'Kapasitas squad sudah penuh', 409);
        }
    }

    private function ensureManage(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }

        if (! $user->can('manage', Squad::class)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengelola squad', 403);
        }
    }
}
