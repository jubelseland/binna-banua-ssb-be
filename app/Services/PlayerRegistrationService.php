<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\AgeGroup;
use App\Models\Batch;
use App\Models\PlayerRegistration;
use App\Models\PlayerRegistrationStatusHistory;
use App\Models\RegistrationDocument;
use App\Models\Student;
use App\Models\StudentActivationToken;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Repositories\Contracts\PlayerRegistrationRepositoryInterface;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Database\Seeders\IdentitySeeder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PlayerRegistrationService
{
    public function __construct(
        private PlayerRegistrationRepositoryInterface $registrations,
        private StudentRepositoryInterface $students,
        private UserRepositoryInterface $users,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{registration: PlayerRegistration, status_token: string}
     */
    public function submit(array $data): array
    {
        $tenant = $this->registrations->publicTenant();

        if ($tenant === null) {
            throw new ApiException('PPDB_UNAVAILABLE', 'Pendaftaran pemain sedang tidak tersedia', 503);
        }

        $player = $data['player'];
        $guardian = $data['guardian'];
        $this->validateAgeGroup($tenant->id, $data['age_group_id'] ?? null, (int) $player['birth_year']);
        $statusToken = Str::random(64);

        $registration = DB::transaction(function () use ($tenant, $player, $guardian, $data, $statusToken): PlayerRegistration {
            $registration = $this->registrations->create([
                'tenant_id' => $tenant->id,
                'age_group_id' => $data['age_group_id'] ?? null,
                'registration_number' => $this->registrationNumber(),
                'status' => PlayerRegistration::STATUS_SUBMITTED,
                'player_name' => $player['name'],
                'birth_year' => $player['birth_year'],
                'gender' => $player['gender'] ?? null,
                'address' => $player['address'] ?? null,
                'medical_notes' => $player['medical_notes'] ?? null,
                'guardian_name' => $guardian['name'],
                'guardian_relation' => $guardian['relation'],
                'guardian_phone' => $guardian['phone'],
                'guardian_email' => $guardian['email'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status_token_hash' => hash('sha256', $statusToken),
                'consented_at' => now(),
                'submitted_at' => now(),
            ]);

            $this->recordStatus($registration, null, PlayerRegistration::STATUS_SUBMITTED);

            return $registration;
        });

        return ['registration' => $registration->load(['ageGroup', 'documents', 'statusHistories']), 'status_token' => $statusToken];
    }

    public function findPublic(string $number, string $token): PlayerRegistration
    {
        $registration = $this->registrations->findPublic($number, hash('sha256', $token));

        if ($registration === null) {
            throw $this->publicNotFound();
        }

        return $registration;
    }

    public function upload(string $number, string $token, UploadedFile $file, string $documentType): RegistrationDocument
    {
        $registration = $this->findPublic($number, $token);

        if (in_array($registration->status, [PlayerRegistration::STATUS_REJECTED, PlayerRegistration::STATUS_CONVERTED], true)) {
            throw new ApiException('REGISTRATION_LOCKED', 'Pendaftaran tidak dapat menerima dokumen lagi', 409);
        }

        $path = 'private/player-registrations/' . $registration->id . '/' . Str::uuid() . '.' . $file->extension();
        $stored = false;

        try {
            $stored = Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));

            if (! $stored) {
                throw new RuntimeException('Dokumen pendaftaran gagal disimpan');
            }

            return $this->registrations->createDocument([
                'tenant_id' => $registration->tenant_id,
                'player_registration_id' => $registration->id,
                'document_type' => $documentType,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'size' => $file->getSize(),
                'verification_status' => 'pending',
            ]);
        } catch (Throwable $exception) {
            if ($stored) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }
    }

    /** @return LengthAwarePaginator<int, PlayerRegistration> */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $this->ensurePermission($user, 'staff.registration.view');

        return $this->registrations->paginateForTenant($user, $filters, (int) ($filters['per_page'] ?? 15));
    }

    public function show(User $user, string $id): PlayerRegistration
    {
        $this->ensurePermission($user, 'staff.registration.view');
        $registration = $this->registrations->findByTenant($user, $id);

        if ($registration === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Pendaftaran pemain tidak ditemukan', 404);
        }

        Gate::forUser($user)->authorize('view', $registration);

        return $registration;
    }

    /** @param array{status: string, note?: string|null} $data */
    public function updateStatus(User $user, string $id, array $data): PlayerRegistration
    {
        $this->ensurePermission($user, 'staff.registration.review');
        $registration = $this->show($user, $id);
        Gate::forUser($user)->authorize('updateStatus', $registration);

        if ($registration->status === PlayerRegistration::STATUS_CONVERTED) {
            throw new ApiException('REGISTRATION_LOCKED', 'Pendaftaran sudah dikonversi menjadi siswa', 409);
        }

        return DB::transaction(function () use ($registration, $user, $data): PlayerRegistration {
            $from = $registration->status;
            $updated = $this->registrations->update($registration, [
                'status' => $data['status'],
                'reviewed_at' => now(),
            ]);
            $this->recordStatus($updated, $from, $data['status'], $user, $data['note'] ?? null);

            return $updated->load(['ageGroup', 'documents', 'statusHistories']);
        });
    }

    /** @param array{verification_status: string, verification_notes?: string|null} $data */
    public function verifyDocument(User $user, string $registrationId, string $documentId, array $data): RegistrationDocument
    {
        $this->ensurePermission($user, 'staff.registration.document.verify');
        $registration = $this->show($user, $registrationId);
        $document = $this->registrations->findDocumentForTenant($user, $registration->id, $documentId);

        if ($document === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Dokumen pendaftaran tidak ditemukan', 404);
        }

        Gate::forUser($user)->authorize('verifyDocument', $registration);
        $document->forceFill([
            'verification_status' => $data['verification_status'],
            'verification_notes' => $data['verification_notes'] ?? null,
            'verified_by' => $user->id,
            'verified_at' => now(),
        ])->save();

        return $document->refresh();
    }

    /** @return array{registration: PlayerRegistration, student: Student, user: User, activation_token: string|null, activation_expires_at: string|null} */
    public function convert(User $user, string $id, string $batchId, ?string $playerNumber = null): array
    {
        $this->ensurePermission($user, 'staff.registration.convert');
        $registration = $this->show($user, $id);
        Gate::forUser($user)->authorize('convert', $registration);
        $batch = Batch::query()->where('tenant_id', $user->tenant_id)->whereKey($batchId)->first();

        if ($batch === null) {
            throw new ApiException('VALIDATION_ERROR', 'Batch siswa tidak ditemukan', 422);
        }

        if ($registration->status === PlayerRegistration::STATUS_CONVERTED && $registration->student !== null) {
            return ['registration' => $registration, 'student' => $registration->student, 'user' => $registration->student->user, 'activation_token' => null, 'activation_expires_at' => null];
        }

        if ($registration->status !== PlayerRegistration::STATUS_ACCEPTED) {
            throw new ApiException('REGISTRATION_NOT_ACCEPTED', 'Pendaftaran harus berstatus diterima sebelum dikonversi', 409);
        }

        return DB::transaction(function () use ($user, $registration, $batch, $playerNumber): array {
            $login = 'siswa.' . strtolower($registration->registration_number);
            $studentUser = $this->users->create([
                'tenant_id' => $user->tenant_id,
                'name' => $registration->player_name,
                'username' => $login,
                'email' => $login . '@ssb.local',
                'password' => Hash::make(Str::random(32)),
                'role' => UserRole::Siswa,
                'is_active' => true,
            ]);
            (new IdentitySeeder)->assignRole($studentUser, UserRole::Siswa->value);

            $student = $this->students->create([
                'tenant_id' => $user->tenant_id,
                'user_id' => $studentUser->id,
                'batch_id' => $batch->id,
                'player_number' => $playerNumber ?? $registration->registration_number,
                'name' => $registration->player_name,
                'birth_year' => $registration->birth_year,
                'birthdate' => $registration->birth_year . '-01-01',
                'gender' => $registration->gender,
                'address' => $registration->address,
                'medical_notes' => $registration->medical_notes,
                'join_date' => now()->toDateString(),
                'status' => 'active',
            ]);
            StudentGuardian::query()->create([
                'tenant_id' => $user->tenant_id,
                'student_id' => $student->id,
                'name' => $registration->guardian_name,
                'relation' => $registration->guardian_relation,
                'phone' => $registration->guardian_phone,
                'email' => $registration->guardian_email,
                'is_primary_contact' => true,
                'is_emergency_contact' => true,
            ]);

            $activationToken = Str::random(64);
            $activationExpiresAt = now()->addDays(7);
            StudentActivationToken::query()->create([
                'tenant_id' => $user->tenant_id,
                'player_registration_id' => $registration->id,
                'student_id' => $student->id,
                'user_id' => $studentUser->id,
                'token_hash' => hash('sha256', $activationToken),
                'expires_at' => $activationExpiresAt,
            ]);

            $updatedRegistration = $this->registrations->update($registration, [
                'student_id' => $student->id,
                'status' => PlayerRegistration::STATUS_CONVERTED,
            ]);
            $this->recordStatus($updatedRegistration, PlayerRegistration::STATUS_ACCEPTED, PlayerRegistration::STATUS_CONVERTED, $user);

            return [
                'registration' => $updatedRegistration->load(['ageGroup', 'documents', 'statusHistories']),
                'student' => $student->load('user'),
                'user' => $studentUser,
                'activation_token' => $activationToken,
                'activation_expires_at' => $activationExpiresAt->toISOString(),
            ];
        });
    }

    private function registrationNumber(): string
    {
        do {
            $number = 'PPDB-' . now()->year . '-' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (PlayerRegistration::query()->where('registration_number', $number)->exists());

        return $number;
    }

    private function validateAgeGroup(string $tenantId, ?string $ageGroupId, int $birthYear): void
    {
        if ($ageGroupId === null) {
            return;
        }

        $ageGroup = AgeGroup::query()->withoutGlobalScopes()->where('tenant_id', $tenantId)->whereKey($ageGroupId)->where('is_active', true)->first();

        if ($ageGroup === null || ! $ageGroup->acceptsBirthYear($birthYear)) {
            throw new ApiException('VALIDATION_ERROR', 'Kelompok usia tidak sesuai dengan tahun lahir pemain', 422);
        }
    }

    private function recordStatus(PlayerRegistration $registration, ?string $from, string $to, ?User $user = null, ?string $note = null): void
    {
        PlayerRegistrationStatusHistory::query()->create([
            'tenant_id' => $registration->tenant_id,
            'player_registration_id' => $registration->id,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => $user?->id,
            'note' => $note,
        ]);
    }

    private function ensurePermission(User $user, string $permission): void
    {
        if (! $user->hasRole('admin') && ! $user->hasPermission($permission)) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin untuk modul PPDB', 403);
        }

        if ($user->tenant_id === null) {
            throw new ApiException('FORBIDDEN_ROLE', 'Akun belum terhubung ke SSB', 403);
        }
    }

    private function publicNotFound(): ApiException
    {
        return new ApiException('RESOURCE_NOT_FOUND', 'Pendaftaran tidak ditemukan atau token tidak valid', 404);
    }
}
