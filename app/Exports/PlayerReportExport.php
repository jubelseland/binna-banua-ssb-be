<?php

namespace App\Exports;

use App\Exports\Concerns\HasProfessionalExcelPresentation;
use App\Models\PlayerReport;
use App\Models\User;
use App\Support\TenantTimezone;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;

/** @implements FromCollection<int, array<int, mixed>> */
final class PlayerReportExport extends SafeExcelValueBinder implements FromCollection, WithHeadings, WithStyles
{
    use HasProfessionalExcelPresentation;

    /** @param Builder<PlayerReport> $query */
    public function __construct(private readonly Builder $query) {}

    /** @return Collection<int, array<int, mixed>> */
    public function collection(): Collection
    {
        return $this->query
            ->with(['student', 'trainingPeriod'])
            ->orderBy('player_reports.training_period_id')
            ->orderBy('player_reports.student_id')
            ->get()
            ->map(fn (PlayerReport $report): array => $this->mapReport($report));
    }

    public function headings(): array
    {
        return ['Nama siswa', 'Periode rapor', 'Nama file', 'Tipe file', 'Ukuran file (byte)', 'Tanggal upload'];
    }

    /** @return array<int, mixed> */
    private function mapReport(PlayerReport $report): array
    {
        $uploadedAt = $report->getAttribute('created_at');
        $user = auth()->user();

        return [
            $report->student?->name,
            $report->trainingPeriod?->name,
            $report->original_name,
            $report->mime_type,
            $report->file_size,
            $this->formatDate($uploadedAt instanceof CarbonInterface ? $uploadedAt : null, $user instanceof User ? $user : null),
        ];
    }

    private function formatDate(?CarbonInterface $date, ?User $user): ?string
    {
        return $date === null
            ? null
            : CarbonImmutable::instance($date)->setTimezone(TenantTimezone::forUser($user))->format('Y-m-d H:i:s');
    }
}
