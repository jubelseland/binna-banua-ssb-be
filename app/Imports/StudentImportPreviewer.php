<?php

namespace App\Imports;

use App\Exceptions\PhoneNumberValidationException;
use App\Models\IdentityPhone;
use App\Models\User;
use App\Services\PhoneNumberNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class StudentImportPreviewer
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
        $import = new StudentImport($actor);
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
        $errorFieldsByRow = [];

        foreach ($validator->errors()->messages() as $key => $messages) {
            if (preg_match('/^(\d+)\./', $key, $matches) === 1) {
                $rowIndex = (int) $matches[1];
                $errorsByRow[$rowIndex][] = $messages[0];
                $errorFieldsByRow[$rowIndex][] = substr($key, strlen($matches[0]));
            }
        }

        $phoneRegistryEnabled = config('phone_registry.writes_enabled', false);
        $phoneRegistryReady = Schema::hasTable('canonical_identities')
            && Schema::hasTable('identity_phones')
            && Schema::hasColumn('students', 'canonical_identity_id');
        $phoneNumbersByRow = [];
        $phoneErrorsByRow = [];

        if ($phoneRegistryEnabled && $phoneRegistryReady) {
            $normalizer = app(PhoneNumberNormalizer::class);

            foreach ($rows as $index => $row) {
                $phone = $row['no_telp'] ?? null;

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
            $birthDate = $row['tanggal_lahir'] ?? null;
            $errors = $errorsByRow[$index] ?? [];

            if ($phoneRegistryEnabled && filled($row['no_telp'] ?? null)) {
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

            $previewRows[] = [
                'row_number' => $index + 2,
                'name' => $row['nama_lengkap'] ?? null,
                'birth_date' => $birthDate,
                'birth_place' => $row['tempat_lahir'] ?? null,
                'religion' => $row['agama'] ?? null,
                'nik' => $row['nik'] ?? null,
                'nisn' => $row['nisn'] ?? null,
                'gender' => $row['jenis_kelamin'] ?? null,
                'address' => $row['alamat'] ?? null,
                'phone' => $row['no_telp'] ?? null,
                'join_date' => $row['tanggal_bergabung'] ?? null,
                'email' => $row['email_akun'] ?? null,
                'password' => is_string($birthDate) && ! in_array('tanggal_lahir', $errorFieldsByRow[$index] ?? [], true)
                    ? StudentImport::defaultPasswordFromBirthDate($birthDate)
                    : null,
                'registration_status' => 'accepted',
                'player_status' => 'active',
                'errors' => $errors,
                'is_valid' => $errors === [],
            ];
        }

        $invalidCount = count(array_filter($previewRows, fn (array $row): bool => ! $row['is_valid']));
        $generalErrors = $rows === [] ? ['File tidak berisi data siswa pada sheet pertama.'] : [];

        return [
            'rows' => $previewRows,
            'valid_count' => count($previewRows) - $invalidCount,
            'invalid_count' => $invalidCount,
            'is_valid' => $rows !== [] && $invalidCount === 0,
            'errors' => $generalErrors,
        ];
    }
}
