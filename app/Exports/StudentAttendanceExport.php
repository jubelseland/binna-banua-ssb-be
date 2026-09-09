<?php

namespace App\Exports;

use App\Models\StudentAttendanceEntry;
use App\Support\StudentValueLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentAttendanceExport extends SafeExcelValueBinder implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(private readonly Builder $query) {}

    /** @return Collection<int, array<int, mixed>> */
    public function collection(): Collection
    {
        return $this->query
            ->with(['trainingSession', 'student'])
            ->get()
            ->map(fn (StudentAttendanceEntry $entry): array => [
                $entry->trainingSession?->session_date?->format('Y-m-d'),
                $entry->student?->name,
                StudentValueLabel::status($entry->status),
                StudentValueLabel::source($entry->source),
                $entry->checked_at?->format('Y-m-d H:i:s'),
                $entry->notes,
            ]);
    }

    public function headings(): array
    {
        return ['Tanggal sesi', 'Nama siswa', 'Status', 'Sumber', 'Waktu dicatat', 'Catatan'];
    }
}
