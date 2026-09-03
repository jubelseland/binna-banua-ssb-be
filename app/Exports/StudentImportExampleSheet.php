<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

final class StudentImportExampleSheet implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    public function array(): array
    {
        return [
            ['Alya Draft', '2012-01-15', '3174010101120001', '0098765432', 'Perempuan', 'Jl. Merdeka No. 1', '2026-01-05', 'Draft', 'Menunggu', 'alya.draft@example.com', 'password123'],
            ['Bagas Submitted', '2011-05-20', null, '0098765433', 'Laki-laki', 'Jl. Sudirman No. 2', '2026-01-06', 'Diajukan', 'Aktif', 'bagas.submitted@example.com', 'password123'],
            ['Citra Review', '2013-08-10', '3174011008130003', null, 'Perempuan', 'Jl. Diponegoro No. 3', '2026-01-07', 'Sedang ditinjau', 'Tidak aktif', 'citra.review@example.com', 'password123'],
            ['Daffa Accepted', '2010-11-03', null, '0098765435', 'Laki-laki', 'Jl. Pahlawan No. 4', '2026-01-08', 'Diterima', 'Alumni', 'daffa.accepted@example.com', 'password123'],
            ['Eka Rejected', '2012-02-25', '3174012502120005', '0098765436', 'Perempuan', null, '2026-01-09', 'Ditolak', 'Menunggu', 'eka.rejected@example.com', 'password123'],
            ['Fajar Waitlisted', '2011-09-18', null, null, 'Laki-laki', 'Jl. Mawar No. 6', '2026-01-10', 'Daftar tunggu', 'Aktif', 'fajar.waitlisted@example.com', 'password123'],
            ['Uji Import Siswa Baru', '2012-12-12', '3174011212120012', '0098765499', 'Laki-laki', 'Jl. SSB Baru No. 12', '2026-09-03', 'Diterima', 'Aktif', 'uji.import.siswa.20260903@example.com', 'password123'],
        ];
    }

    public function headings(): array
    {
        return (new StudentImportTemplateSheet)->headings();
    }

    public function title(): string
    {
        return 'Contoh Data';
    }
}
