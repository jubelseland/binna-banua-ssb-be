<?php

namespace App\Imports;

use App\Exceptions\PhoneNumberValidationException;
use App\Models\IdentityPhone;
use App\Models\Role;
use App\Models\Squad;
use App\Models\User;
use App\Services\PhoneNumberNormalizer;
use App\Support\StudentValueLabel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class EmployeeImportPreviewer
{
    /**
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     valid_count: int,
     *     invalid_count: int,
     *     is_valid: bool,
     *     errors: array<int, string>
     * }
     */
    public function preview(User $actor, UploadedFile $file): array
    {
        $import = new EmployeeImport($actor);
        $sheetRows = Excel::toCollection($import, $file)->get(0, collect());
        $rows = $sheetRows instanceof Collection
            ? $sheetRows->map(fn (Collection $row, int $index): array => $import->prepareForValidation($row->all(), $index))->values()->all()
            : [];
        $rules = [];

        foreach ($import->rules() as $field => $fieldRules) {
            $rules['*.' . $field] = $fieldRules;
        }

        $validator = Validator::make($rows, $rules, $import->customValidationMessages());
        $errorsByRow = [];

        foreach ($validator->errors()->messages() as $key => $messages) {
            if (preg_match('/^(\d+)\./', $key, $matches) === 1) {
                foreach ($messages as $message) {
                    $errorsByRow[(int) $matches[1]][] = $message;
                }
            }
        }

        $roleCodes = Role::query()->where('tenant_id', $actor->tenant_id)->pluck('code')->flip();
        $squadCodes = Squad::query()->where('tenant_id', $actor->tenant_id)->pluck('code')->flip();
        $canCreateRoles = $actor->hasRole('admin') || $actor->hasPermission('role.create');
        $phoneRegistryEnabled = config('phone_registry.writes_enabled', false);
        $phoneRegistryReady = Schema::hasTable('canonical_identities')
            && Schema::hasTable('identity_phones')
            && Schema::hasColumn('employees', 'canonical_identity_id');
        $phoneNumbersByRow = [];
        $phoneErrorsByRow = [];

        if ($phoneRegistryEnabled && $phoneRegistryReady) {
            $normalizer = app(PhoneNumberNormalizer::class);

            foreach ($rows as $index => $row) {
                $phone = $row['telepon'] ?? null;

                if (! filled($phone)) {
                    continue;
                }

                try {
                    $phoneNumbersByRow[$index] = $normalizer->normalize((string) $phone, config('phone_registry.default_region'));
                } catch (PhoneNumberValidationException) {
                    $phoneErrorsByRow[$index] = 'Nomor telepon tidak valid. Periksa format dan kode negara.';
                }
            }
        }

        $phoneClaims = $phoneRegistryEnabled && $phoneRegistryReady
            ? IdentityPhone::query()
                ->whereIn('phone_e164', array_values($phoneNumbersByRow))
                ->get()
                ->keyBy('phone_e164')
            : collect();
        $seenPhoneNumbers = [];
        $previewRows = [];

        foreach ($rows as $index => $row) {
            $errors = $errorsByRow[$index] ?? [];
            $roleName = trim((string) ($row['peran'] ?? ''));
            $roleCode = Str::slug($roleName, '_');
            $squadCode = trim((string) ($row['kode_tim'] ?? ''));

            if ($roleName !== '' && ($roleCode === '' || $roleCode === 'siswa')) {
                $errors[] = 'Nama role Official tidak valid.';
            }

            if ($roleName !== '' && $roleCode !== '' && $roleCode !== 'siswa' && ! $roleCodes->has($roleCode) && ! $canCreateRoles) {
                $errors[] = 'Anda tidak memiliki izin membuat role baru.';
            }

            if ($squadCode !== '') {
                if ($roleCode !== 'pelatih') {
                    $errors[] = 'Kode tim hanya dapat diisi untuk role Pelatih.';
                }

                if (str_contains($squadCode, ',')) {
                    $errors[] = 'Satu pelatih hanya dapat dihubungkan ke satu kode tim aktif.';
                }

                if (! $squadCodes->has($squadCode)) {
                    $errors[] = "Kode tim {$squadCode} tidak ditemukan pada Akademi ini.";
                }
            }

            if ($phoneRegistryEnabled && filled($row['telepon'] ?? null)) {
                if (! $phoneRegistryReady) {
                    $errors[] = 'Registry telepon belum siap untuk perubahan ini. Hubungi administrator.';
                } elseif (isset($phoneErrorsByRow[$index])) {
                    $errors[] = $phoneErrorsByRow[$index];
                } elseif (isset($phoneNumbersByRow[$index])) {
                    $phoneE164 = $phoneNumbersByRow[$index];
                    $claim = $phoneClaims->get($phoneE164);

                    if ($claim instanceof IdentityPhone) {
                        $errors[] = $claim->getRawOriginal('claim_status') === 'released'
                            ? 'Nomor telepon memiliki riwayat klaim dan perlu ditinjau.'
                            : 'Nomor telepon sudah digunakan identitas lain.';
                    } elseif (isset($seenPhoneNumbers[$phoneE164])) {
                        $errors[] = 'Nomor telepon hanya boleh dicantumkan satu kali dalam satu file import.';
                    } else {
                        $seenPhoneNumbers[$phoneE164] = true;
                    }
                }
            }

            $errors = array_values(array_unique($errors));

            $previewRows[] = [
                'row_number' => $index + 2,
                'name' => $row['nama_lengkap'] ?? null,
                'role' => $row['peran'] ?? null,
                'squad_code' => $row['kode_tim'] ?? null,
                'nik' => $row['nik'] ?? null,
                'ktp_number' => $row['no_ktp'] ?? null,
                'kta_number' => $row['no_kta'] ?? null,
                'license_number' => $row['lisensi'] ?? null,
                'phone' => $row['telepon'] ?? null,
                'address' => $row['alamat'] ?? null,
                'birth_date' => $row['tanggal_lahir'] ?? null,
                'birth_place' => $row['tempat_lahir'] ?? null,
                'gender' => StudentValueLabel::gender($row['jenis_kelamin'] ?? null),
                'religion' => StudentValueLabel::religion($row['agama'] ?? null),
                'join_date' => $row['tanggal_bergabung'] ?? null,
                'employment_status' => StudentValueLabel::employmentStatus($row['status_kepegawaian'] ?? 'active'),
                'email' => $row['email_akun'] ?? null,
                'password' => $row['password_akun'] ?? null,
                'errors' => $errors,
                'is_valid' => $errors === [],
            ];
        }

        $invalidCount = count(array_filter($previewRows, fn (array $row): bool => ! $row['is_valid']));
        $generalErrors = $rows === [] ? ['File tidak berisi data Official pada sheet pertama.'] : [];

        return [
            'rows' => $previewRows,
            'valid_count' => count($previewRows) - $invalidCount,
            'invalid_count' => $invalidCount,
            'is_valid' => $rows !== [] && $invalidCount === 0,
            'errors' => $generalErrors,
        ];
    }
}
