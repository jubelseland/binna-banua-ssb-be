<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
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
            ? $sheetRows->map(fn (Collection $row): array => $row->all())->values()->all()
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

        $previewRows = [];

        foreach ($rows as $index => $row) {
            $birthDate = $row['tanggal_lahir'] ?? null;
            $errors = $errorsByRow[$index] ?? [];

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

        $invalidCount = count($errorsByRow);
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
