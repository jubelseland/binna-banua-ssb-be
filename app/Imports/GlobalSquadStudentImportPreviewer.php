<?php

namespace App\Imports;

use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\User;
use App\Support\StudentAge;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

final class GlobalSquadStudentImportPreviewer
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
        $import = new GlobalSquadStudentImport($actor);
        $sheetRows = Excel::toCollection($import, $file)->get(0, collect());
        $rows = $sheetRows instanceof Collection
            ? $sheetRows
                ->map(fn (Collection $row): array => $import->prepareForValidation($row->all(), 0))
                ->values()
                ->all()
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

        $squadCodes = collect($rows)
            ->pluck('kode_tim')
            ->filter()
            ->map(fn (string $code): string => mb_strtolower($code))
            ->unique()
            ->values();
        $studentCodes = collect($rows)
            ->pluck('kode_siswa')
            ->filter()
            ->unique()
            ->values();
        $squads = Squad::query()
            ->where('tenant_id', $actor->tenant_id)
            ->where('is_active', true)
            ->whereIn('code', $squadCodes->all())
            ->with('ageClass')
            ->get()
            ->keyBy(fn (Squad $squad): string => mb_strtolower((string) $squad->code));
        $students = Student::query()
            ->where('tenant_id', $actor->tenant_id)
            ->whereIn('student_code', $studentCodes->all())
            ->get()
            ->keyBy('student_code');
        $activeMembershipStudentIds = $students->isEmpty()
            ? collect()
            : StudentSquadMembership::query()
                ->whereIn('student_id', $students->modelKeys())
                ->where('status', StudentSquadMembership::STATUS_ACTIVE)
                ->pluck('student_id')
                ->map(fn (string $studentId): string => $studentId);
        $seenStudentIds = [];
        $previewRows = [];

        foreach ($rows as $index => $row) {
            $errors = $errorsByRow[$index] ?? [];
            $teamCode = (string) ($row['kode_tim'] ?? '');
            $studentCode = (string) ($row['kode_siswa'] ?? '');
            $squad = $squads->get(mb_strtolower($teamCode));
            $student = $students->get($studentCode);

            if (filled($teamCode) && ! $squad instanceof Squad) {
                $errors[] = "Kode Tim '{$teamCode}' tidak ditemukan atau tidak aktif pada SSB ini.";
            }

            if (filled($studentCode) && ! $student instanceof Student) {
                $errors[] = "Siswa dengan kode '{$studentCode}' tidak ditemukan pada Akademi ini.";
            }

            if ($student instanceof Student) {
                if ($squad instanceof Squad && StudentAge::fromBirthDate($student->birth_date) !== $squad->ageClass?->age) {
                    $errors[] = "Usia siswa tidak sesuai dengan kelompok usia Tim {$squad->name}.";
                }

                if ($activeMembershipStudentIds->contains((string) $student->getKey())) {
                    $errors[] = "Siswa '{$student->name}' sudah memiliki Tim aktif.";
                }
            }

            if ($student instanceof Student) {
                if (isset($seenStudentIds[$student->getKey()])) {
                    $errors[] = 'Siswa yang sama hanya boleh tercantum satu kali dalam satu file import.';
                } else {
                    $seenStudentIds[$student->getKey()] = true;
                }
            }

            $errors = array_values(array_unique($errors));

            $previewRows[] = [
                'row_number' => $index + 2,
                'team_code' => $teamCode,
                'team_name' => $squad?->name,
                'student_code' => $studentCode,
                'student_name' => $student?->name,
                'start_date' => $row['tanggal_mulai'] ?? null,
                'notes' => $row['catatan'] ?? null,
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
