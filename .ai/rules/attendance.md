---
paths:
  - 'app/Services/StudentAttendanceService.php'
  - 'app/Models/StudentAttendanceEntry.php'
  - 'app/Http/Controllers/Api/V1/StudentAttendanceController.php'
  - 'app/Http/Controllers/Api/V1/CoachPlayerAttendanceController.php'
  - 'app/Http/Controllers/Api/V1/AdminAttendanceController.php'
---

# Absensi pemain (MOD-07)

## Dua dunia absensi

Tabel `attendances` (FK `schedules`/`batches`) adalah modul lama. Jangan dihapus. Domain SIMS memakai `student_attendance_entries` → `training_sessions`.

## QR adalah identitas siswa, pelatih yang scan

Payload scan = `student_id`. Sesi sudah di URL. QR boleh di kartu, stiker, atau layar profil. Bukan tiket sesi dan bukan absensi pegawai.

## Unique session+siswa adalah idempotensi scan

Scan ulang mengembalikan baris lama. Manual kedua → 409. Koreksi hanya PATCH. Tidak ada tabel `*_runs` untuk scan.

## Sesi cancelled bukan status absensi

`training_sessions.status = cancelled` artinya latihan tidak jadi. Tolak absen baru. Status siswa tetap `hadir`/`terlambat`/`izin`/`sakit`/`alpa`.
