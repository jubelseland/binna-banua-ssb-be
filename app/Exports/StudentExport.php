<?php

namespace App\Exports;

use App\Models\Student;
use App\Models\User;
use App\Support\StudentValueLabel;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

final class StudentExport extends SafeExcelValueBinder implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(private readonly User $actor) {}

    /** @return Collection<int, array<int, mixed>> */
    public function collection(): Collection
    {
        return Student::query()
            ->where('tenant_id', $this->actor->tenant_id)
            ->with('user')
            ->get()
            ->map(fn (Student $student): array => [
                $student->name,
                $student->birth_date?->format('Y-m-d'),
                $student->birth_place,
                StudentValueLabel::religion($student->religion),
                $student->nik,
                $student->nisn,
                StudentValueLabel::gender($student->gender),
                $student->address,
                $student->phone,
                $student->join_date?->format('Y-m-d'),
                StudentValueLabel::registrationStatus($student->registration_status),
                StudentValueLabel::playerStatus($student->player_status),
                $student->user?->email,
            ]);
    }

    public function headings(): array
    {
        return ['Nama lengkap', 'Tanggal lahir', 'Tempat lahir', 'Agama', 'NIK', 'NISN', 'Jenis kelamin', 'Alamat', 'No. telepon', 'Tanggal bergabung', 'Status pendaftaran', 'Status pemain', 'Email akun'];
    }
}
