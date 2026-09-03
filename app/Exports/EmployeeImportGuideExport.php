<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

final class EmployeeImportGuideExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    public function array(): array
    {
        return [
            ['nama_lengkap *', 'Wajib (*)', 'Nama lengkap pegawai.'],
            ['nomor_employee', 'Opsional', 'Nomor identitas employee.'],
            ['peran *', 'Wajib (*)', 'Gunakan Pelatih atau nama role custom. Role baru akan dibuat otomatis jika belum ada. Lihat contoh Pelatih dan role custom pada sheet Contoh Data.'],
            ['telepon', 'Opsional', 'Nomor telepon pegawai.'],
            ['alamat', 'Opsional', 'Alamat pegawai.'],
            ['tanggal_lahir', 'Opsional', 'Format tanggal YYYY-MM-DD.'],
            ['tanggal_bergabung', 'Opsional', 'Format tanggal YYYY-MM-DD.'],
            ['status_kepegawaian', 'Opsional', 'Pilihan: Aktif atau Tidak aktif. Lihat kedua contoh pada sheet Contoh Data.'],
            ['Catatan akun', 'Otomatis', 'Import Excel selalu membuat akun pengguna baru dan menetapkan role pada kolom peran. Tidak ada opsi menghubungkan akun pada import.'],
            ['email_akun *', 'Wajib (*)', 'Email akun employee baru.'],
            ['password_akun *', 'Wajib (*)', 'Minimal 8 karakter untuk akun employee baru.'],
        ];
    }

    public function headings(): array
    {
        return ['Kolom', 'Keterangan', 'Petunjuk'];
    }

    public function title(): string
    {
        return 'Petunjuk';
    }
}
