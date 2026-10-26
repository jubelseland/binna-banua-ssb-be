<?php

namespace App\Exports;

use App\Exports\Concerns\HasProfessionalExcelPresentation;
use App\Models\StudentScholarship;
use App\Models\StudentSquadMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;

final class ScholarshipStudentExport extends SafeExcelValueBinder implements FromCollection, WithHeadings, WithStyles
{
    use HasProfessionalExcelPresentation;

    /** @param Builder<StudentScholarship> $query */
    public function __construct(private readonly Builder $query) {}

    /** @return Collection<int, array<int, mixed>> */
    public function collection(): Collection
    {
        return $this->query
            ->with([
                'student:id,student_code,name,nisn,nik',
                'student.squadMemberships' => fn (HasMany $membershipQuery): HasMany => $membershipQuery
                    ->where('status', StudentSquadMembership::STATUS_ACTIVE)
                    ->orderByDesc('starts_at')
                    ->orderByDesc('id')
                    ->with(['squad:id,name,age_class_id', 'squad.ageClass:id,name']),
                'scholarship:id,name,discount_type,discount_value',
            ])
            ->orderBy('starts_on')
            ->orderBy('student_id')
            ->get()
            ->map(fn (StudentScholarship $studentScholarship): array => [
                $studentScholarship->student?->student_code,
                $studentScholarship->student?->name,
                $studentScholarship->student?->squadMemberships->first()?->squad?->ageClass?->name,
                $studentScholarship->student?->squadMemberships->first()?->squad?->name,
                $studentScholarship->student?->nisn,
                $studentScholarship->student?->nik,
                $studentScholarship->scholarship?->name,
                $this->discountTypeLabel($studentScholarship),
                $this->discountValueLabel($studentScholarship),
                $studentScholarship->starts_on?->format('Y-m-d'),
                $studentScholarship->ends_on?->format('Y-m-d'),
                $studentScholarship->is_active ? 'Aktif' : 'Tidak aktif',
            ]);
    }

    public function headings(): array
    {
        return ['Kode siswa', 'Nama siswa', 'KU', 'Tim', 'NISN', 'NIK', 'Kategori beasiswa', 'Jenis diskon', 'Nilai diskon', 'Mulai', 'Selesai', 'Status'];
    }

    private function discountTypeLabel(StudentScholarship $studentScholarship): ?string
    {
        return match ($studentScholarship->scholarship?->discount_type) {
            'full' => 'Gratis penuh',
            'percentage' => 'Persentase',
            'fixed' => 'Nominal tetap',
            default => null,
        };
    }

    private function discountValueLabel(StudentScholarship $studentScholarship): ?string
    {
        return match ($studentScholarship->scholarship?->discount_type) {
            'full' => '100% (Gratis penuh)',
            'percentage' => number_format((float) $studentScholarship->scholarship?->discount_value, 0, ',', '.') . '%',
            'fixed' => 'Rp' . number_format((float) $studentScholarship->scholarship?->discount_value, 0, ',', '.'),
            default => null,
        };
    }
}
