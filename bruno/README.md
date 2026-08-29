# Koleksi API SIMS-SSB

Koleksi ini disusun berdasarkan halaman yang memakai API PWA: student dan coach.
Panel admin utama menggunakan Filament Web. Request admin staff tetap disimpan sementara di `30-admin/` untuk audit berikutnya.

## Struktur

- `00-auth/` — login student/coach, user aktif, logout, dan reset password.
- `10-student/` — dashboard, profil, kontak wali, dan riwayat squad siswa.
- `20-coach/` — profil coach, daftar siswa, jadwal, absensi, penilaian, turnamen, dan laporan.
- `30-admin/` — modul admin yang tetap dipertahankan sementara untuk direview kemudian, termasuk membership squad, penugasan pelatih, dan promosi.
- `90-shared/` — notifikasi dan read API kelompok usia/squad yang dapat dipakai staff maupun coach.
- `30-admin/09-fixtures/` — fixture CSV untuk request import siswa admin.
- `environments/` — konfigurasi URL, credential lokal, token, dan ID data.

## PPDB

- Jalankan `05-ppdb-public/01-submit-registration` terlebih dahulu. Response menyimpan `registrationId`, `registrationNumber`, dan `registrationStatusToken`.
- Gunakan `05-ppdb-public/02-check-status` atau `03-upload-document` dengan token status tersebut.
- Untuk operasional staff, gunakan `30-admin/11-player-registrations/` setelah login admin staff.
- Status `accepted` diperlukan sebelum `05-convert-to-student`; request convert membutuhkan `batchId` tenant yang sama.

## Urutan menjalankan request

1. Pilih environment `local`.
2. Jalankan `00-auth/01-login-student` atau `00-auth/02-login-coach`.
3. Token otomatis disimpan ke `studentToken` atau `coachToken`, sekaligus ke `token` untuk request shared.
4. Jalankan request sesuai halaman yang sedang diuji.
5. Isi ID seperti `batchId`, `studentId`, `scheduleId`, dan `tournamentId` jika belum tersedia. Request create tertentu akan menyimpan ID response secara otomatis.

## Catatan

- Semua endpoint memakai base path `/api/v1`.
- Request student memakai `studentToken`; request coach memakai `coachToken`.
- Request admin belum dihapus; modulnya dipisahkan di `30-admin/` agar audit berikutnya mudah dilakukan.
- Request di koleksi ini adalah contoh/test client, bukan implementasi route Laravel.
- `30-admin/10-squads/06-run-promotion` wajib mengirim `idempotency_key`. Key yang sama tidak akan mempromosikan dua kali, jadi ganti `promotionIdempotencyKey` untuk menjalankan promosi periode berikutnya.
- Jangan menyimpan token atau password produksi di `environments/local.bru`.
