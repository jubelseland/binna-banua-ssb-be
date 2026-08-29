# Koleksi API SIMS-SSB

Fokus fase ini adalah **backend API** (PWA siswa/pelatih + staff via Sanctum), bukan Filament operasional lapangan.
Request di `30-admin/` adalah kontrak API yang dipakai klien/Bruno; panel Filament SSB untuk modul squad/jadwal/PPDB belum dibangun.

## Struktur

- `00-auth/` — login student/coach, user aktif, logout, dan reset password.
- `10-student/` — dashboard, profil, kontak wali, riwayat squad, jadwal latihan (`05-schedules/`), dan absensi pemain (`06-attendance/`).
- `20-coach/` — profil coach, daftar siswa, jadwal lama (`03-schedules/` = tabel `schedules`/`batches`), jadwal baru (`08-training-schedules/` = `training_sessions`), absensi lama (`04-attendance/`), absensi pemain baru (`09-player-attendance/`), penilaian, turnamen, dan laporan.
- `30-admin/` — modul admin termasuk membership squad, promosi, PPDB, template/exception jadwal (`12-schedules/`), dan rekap absensi pemain (`13-attendance/`).
- `90-shared/` — notifikasi, read API kelompok usia/squad, detail sesi latihan, dan kalender.
- `30-admin/09-fixtures/` — fixture CSV untuk request import siswa admin.
- `environments/` — konfigurasi URL, credential lokal, token, dan ID data.

## PPDB

- Jalankan `05-ppdb-public/01-submit-registration` terlebih dahulu. Response menyimpan `registrationId`, `registrationNumber`, dan `registrationStatusToken`.
- Gunakan `05-ppdb-public/02-check-status` atau `03-upload-document` dengan token status tersebut.
- Untuk operasional staff, gunakan `30-admin/11-player-registrations/` setelah login admin staff.
- Status `accepted` diperlukan sebelum `05-convert-to-student`; request convert membutuhkan `batchId` tenant yang sama.

## Jadwal latihan (MOD-06)

Dua dunia jadwal: `20-coach/03-schedules/` memakai tabel lama `schedules`/`batches`. PWA baru memakai `training_sessions` di folder di bawah.

Urutan Bruno:

1. Login `00-auth/03-login-admin-staff`.
2. Pastikan `squadId` dan `coachProfileId` terisi (seeder `SquadSeeder` atau `90-shared/squads/`).
3. `30-admin/12-schedules/01-list-templates` atau `02-create-template` (create mengisi `scheduleTemplateId` dan generate 14 hari).
4. `04-list-staff-schedules` — salin `trainingSessionId` dari `data.data[0].id`.
5. Exception/libur: extra, cancel, reschedule, relocate, substitute, holiday.
6. Login siswa/pelatih, lalu `10-student/05-schedules/` atau `20-coach/08-training-schedules/` (today / day / week).
7. Detail sesi: `90-shared/training-schedules/01-show-session`.

Job harian `training-sessions:generate --days=14` tidak perlu dijalankan manual setelah create template. Generate ulang tidak menduplikasi (unique template+tanggal).

## Absensi pemain (MOD-07)

Tabel baru `student_attendance_entries` (FK `training_sessions`). Jangan campur dengan `20-coach/04-attendance/` (tabel `attendances`/`schedules`).

Urutan Bruno:

1. Sesi ada (`trainingSessionId` dari seeder/jadwal atau `20-coach/09-player-attendance/01-today`).
2. `02-roster` mengisi `studentId`.
3. Scan atau manual, lalu koreksi. Siswa: `10-student/06-attendance/`. Staff: `30-admin/13-attendance/`.

QR berisi `student_id`; pelatih yang scan. Sesi `cancelled` tidak bisa diabsen.

## Urutan menjalankan request

1. Pilih environment `local`.
2. Jalankan `00-auth/01-login-student` atau `00-auth/02-login-coach`.
3. Token otomatis disimpan ke `studentToken` atau `coachToken`, sekaligus ke `token` untuk request shared.
4. Jalankan request sesuai halaman yang sedang diuji.
5. Isi ID seperti `batchId`, `studentId`, `scheduleId`, dan `tournamentId` jika belum tersedia. Request create tertentu akan menyimpan ID response secara otomatis.

## Catatan

- Semua endpoint memakai base path `/api/v1`.
- Request student memakai `studentToken`; request coach memakai `coachToken`; request `30-admin/` memakai `adminToken`.
- Request di koleksi ini adalah contoh/test client, bukan implementasi route Laravel.
- `30-admin/10-squads/06-run-promotion` wajib mengirim `idempotency_key`. Key yang sama tidak akan mempromosikan dua kali, jadi ganti `promotionIdempotencyKey` untuk menjalankan promosi periode berikutnya.
- Jangan menyimpan token atau password produksi di `environments/local.bru`.
