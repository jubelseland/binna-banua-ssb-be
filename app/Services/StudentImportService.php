<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class StudentImportService
{
    public function __construct(private StudentService $students) {}

    /** @return array{imported: int, failed: int, errors: list<array{row: int, errors: array<string, list<string>>}>} */
    public function import(User $user, UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle === false) {
            throw new RuntimeException('File import tidak dapat dibaca.');
        }

        $headers = fgetcsv($handle);

        if ($headers === false) {
            fclose($handle);

            throw new RuntimeException('File import kosong.');
        }

        $headers = array_map(fn (string $header): string => trim($header), $headers);
        $imported = 0;
        $failed = 0;
        $errors = [];
        $rowNumber = 1;

        while (($values = fgetcsv($handle)) !== false) {
            $rowNumber++;
            $row = array_combine($headers, $values);

            if ($row === false || count(array_filter($row, fn (?string $value): bool => filled($value))) === 0) {
                continue;
            }

            $validation = Validator::make($row, [
                'player_number' => ['nullable', 'string', 'max:50'],
                'name' => ['required', 'string', 'max:150'],
                'birth_year' => ['required', 'integer', 'min:1900', 'max:' . now()->year],
                'gender' => ['nullable', 'string', 'max:20'],
                'address' => ['nullable', 'string'],
                'join_date' => ['required', 'date'],
                'status' => ['nullable', 'in:active,inactive,alumni'],
                'user_id' => ['nullable', 'uuid'],
            ]);

            if ($validation->fails()) {
                $failed++;
                $errors[] = ['row' => $rowNumber, 'errors' => $validation->errors()->toArray()];

                continue;
            }

            try {
                $this->students->createDomain($user, $validation->validated());
                $imported++;
            } catch (RuntimeException $exception) {
                $failed++;
                $errors[] = ['row' => $rowNumber, 'errors' => ['row' => [$exception->getMessage()]]];
            }
        }

        fclose($handle);

        return compact('imported', 'failed', 'errors');
    }
}
