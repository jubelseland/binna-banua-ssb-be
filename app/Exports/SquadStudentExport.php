<?php

namespace App\Exports;

use App\Models\Squad;
use App\Models\StudentSquadMembership;
use App\Models\User;
use App\Support\StudentAge;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

final class SquadStudentExport extends SafeExcelValueBinder implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
{
    public function __construct(
        private readonly User $actor,
        private readonly Squad $squad,
        private readonly ?string $sheetTitle = null,
    ) {}

    /** @return Collection<int, array<int, mixed>> */
    public function collection(): Collection
    {
        return StudentSquadMembership::query()
            ->where('tenant_id', $this->actor->tenant_id)
            ->where('squad_id', $this->squad->getKey())
            ->where('status', StudentSquadMembership::STATUS_ACTIVE)
            ->with('student:id,name,nisn,nik,birth_date')
            ->orderBy('starts_at')
            ->get()
            ->map(fn (StudentSquadMembership $membership): array => [
                $membership->student?->name,
                $membership->student?->nisn,
                $membership->student?->nik,
                $membership->student?->birth_date?->format('Y-m-d'),
                StudentAge::fromBirthDate($membership->student?->birth_date),
                $membership->starts_at?->format('Y-m-d'),
                $membership->notes,
            ]);
    }

    public function headings(): array
    {
        return ['Nama siswa', 'NISN', 'NIK', 'Tanggal lahir', 'Usia', 'Tanggal mulai', 'Catatan'];
    }

    public function title(): string
    {
        return $this->sheetTitle ?? self::titleForSquad($this->squad);
    }

    public static function titleForSquad(Squad $squad): string
    {
        $ageClass = $squad->ageClass;
        $ageClassName = $ageClass?->name ?? 'Kelompok usia belum diatur';
        $ageLabel = $ageClass?->age === null ? '' : ' (U-' . $ageClass->age . ')';
        $title = str_replace(['\\', '/', '*', '?', ':', '[', ']'], '-', $squad->name . ' - ' . $ageClassName . $ageLabel);
        $title = trim(mb_substr(trim($title), 0, 31), "' \t\n\r\0\x0B");

        return $title !== '' ? $title : 'Tim';
    }
}
