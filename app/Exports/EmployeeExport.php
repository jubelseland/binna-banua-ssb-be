<?php

namespace App\Exports;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

final class EmployeeExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(private readonly User $actor) {}

    /** @return Collection<int, array<int, mixed>> */
    public function collection(): Collection
    {
        return Employee::query()
            ->where('tenant_id', $this->actor->tenant_id)
            ->with('user.roles')
            ->get()
            ->map(fn (Employee $employee): array => [
                $employee->full_name,
                $employee->employee_number,
                $employee->user?->roles->pluck('name')->join(', '),
                $employee->phone,
                $employee->address,
                $employee->birth_date?->format('Y-m-d'),
                $employee->join_date?->format('Y-m-d'),
                $employee->employment_status,
                $employee->user?->email,
            ]);
    }

    public function headings(): array
    {
        return ['Nama lengkap', 'Nomor Employee', 'Peran', 'Telepon', 'Alamat', 'Tanggal lahir', 'Tanggal bergabung', 'Status kepegawaian', 'Email akun'];
    }
}
