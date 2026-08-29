# PRD — SIMS-SSB

### Sistem Informasi Manajemen Sekolah Sepak Bola

**Versi:** 2.0 (hasil brainstorming)<br>
**Status:** Draft produk; identity backend (MOD-01-BE) sudah diimplementasi — lihat §4.1.1<br>
**Referensi:** `docs/ERD_SIMS-SSB.md`, `docs/architecture.md`, `docs/API_CONTRACT_SIMS-SSB.md`

---

## 1. Ringkasan Produk

SIMS-SSB adalah sistem web dan Progressive Web App (PWA) untuk mengelola operasional Sekolah Sepak Bola Bina Banua: data pemain, kelompok usia, squad, pelatih, jadwal latihan, absensi, perkembangan skill, raport, turnamen, keuangan, marketplace pickup, pengumuman, PPDB, serta penanganan cedera.

Fase utama melayani satu SSB (single-tenant), tetapi skema data tetap disiapkan agar dapat dikembangkan menjadi multi-tenant. Marketplace publik bukan bagian dari implementasi utama fase ini; konsepnya disimpan terpisah pada `docs/MARKETPLACE_PUBLIC_PICKUP_BRIEF.md` untuk diaktifkan bila diperlukan.

### 1.1 Tujuan Produk

- Mendigitalisasi operasional SSB dari administrasi hingga kegiatan lapangan.
- Memberikan akses PWA kepada pemain dan personel yang membutuhkan aktivitas mobile.
- Menyediakan histori kelompok, jadwal, absensi, penilaian, dan prestasi pemain.
- Memudahkan pengelolaan tagihan siswa dengan nominal yang dapat berbeda.
- Menyediakan proses PPDB dan pembuatan akun siswa.
- Menyediakan marketplace internal dengan model pembayaran dan pickup langsung.
- Menyediakan fondasi yang aman untuk kebutuhan kesehatan dan data anak.

## 2. Peran Pengguna dan Platform

| Role | Platform | Cakupan |
|---|---|---|
| `admin` | Web | Akses penuh administrasi; tidak menggunakan PWA |
| `admin_staff` | Web + PWA | Operasional, personel, absensi, pemain, dan modul sesuai permission |
| `admin_finance` | Web + PWA | Finance, pembayaran, laporan, dan modul sesuai permission |
| `admin_*` lainnya | Web + PWA | Role khusus seperti operasional, kesehatan, atau turnamen |
| `pelatih` | PWA; Web bila diberi permission | Jadwal, roster, absensi, penilaian, cedera, dan turnamen |
| `siswa` | PWA | Jadwal, absensi, perkembangan, tagihan, turnamen, dan marketplace |
| Orang tua/wali | Tidak memiliki akun | Informasinya disimpan sebagai data kontak siswa; dapat menggunakan akun siswa sesuai kebijakan SSB |

Role `admin_*` tidak boleh hanya ditentukan dari nama role. Akses menu dan aksi harus berasal dari permission.

Tidak ada role `orang_tua` dan tidak ada akun PWA khusus orang tua. Satu akun siswa dapat aktif pada beberapa device karena setiap login membuat token Sanctum baru. Tidak ada tabel session device, daftar device, maupun revoke per device; logout hanya mencabut token yang sedang dipakai.

## 3. Ruang Lingkup

### 3.1 Fase 1 — Operasional SSB

- Identity, user, role, permission, dan login multi-device via token Sanctum.
- Profil SSB dan pengaturan absensi.
- Data siswa/pemain dan orang tua sebagai informasi kontak.
- Kelompok usia, squad, membership, dan promosi tahunan.
- Data personel dan profil pelatih.
- Jadwal latihan mingguan dan kalender kegiatan.
- Absensi pemain dengan barcode atau input manual pelatih.
- Absensi personel/pelatih dengan selfie, GPS radius, dan face matching sederhana.
- Penilaian skill, raport, dan prestasi.
- Turnamen dan daftar pemain terpilih.
- PPDB/calon pemain.
- Izin siswa dan izin personel.
- Cedera dan rujukan rumah sakit rekanan.
- Finance, tagihan, pembayaran, dan beasiswa.
- Marketplace internal di PWA siswa dan pelatih dengan pickup langsung.
- Pengumuman, push notification, dan FCM token.
- Export Excel/PDF dan dukungan Bahasa Indonesia/Inggris di PWA.

### 3.2 Future Feature — Marketplace Publik

Marketplace publik untuk landing page tidak dikerjakan pada fase utama. Brief terpisah tersedia di `docs/MARKETPLACE_PUBLIC_PICKUP_BRIEF.md` dengan konsep katalog publik, booking order, pembayaran bila diperlukan, dan pickup di lokasi terdekat atau SSB.

### 3.3 Di luar Scope

- Akun orang tua terpisah.
- Modul pelanggaran/disiplin.
- Kurir dan pengiriman marketplace.
- Bell schedule sekolah dan mata pelajaran.
- Tugas, materi belajar, dan buku online.
- Bracket turnamen otomatis pada fase awal.

## 4. Modul Fungsional

### 4.1 Autentikasi, Role, dan Akun

- Login berbasis akun dan role/capability.
- Admin membuat akun personel atau akun siswa.
- Akun siswa dibuat setelah calon pemain diterima.
- Reset password dan aktivasi akun.
- Login dari banyak device melalui token Sanctum, tanpa manajemen session atau daftar/pencabutan device.
- FCM token untuk push notification menyusul di Sprint 5 bersama modul pengumuman; belum ada di backend.

### 4.1.1 Status implementasi identity (MOD-01-BE)

**Selesai di backend (2026-08-27).** Kartu Notion MOD-01-BE boleh dicentang semua item kecuali audit log.

Yang sudah ada: migrasi tenant / `tenant_settings` / users (`username`, `last_login_at`), tabel RBAC (`roles`, `permissions`, `user_roles`, `role_permissions`), relasi user–tenant, seed 8 role + permission per tenant, login/logout, forgot & reset password, middleware `tenant` / `role` / `permission` / `api-access`, dan API Sanctum (`POST /auth/login` menerima username atau email, `GET /auth/me`). Login dari banyak device tetap dimungkinkan melalui token Sanctum biasa tanpa manajemen session khusus. `admin` Filament-only (tidak login PWA). Tidak ada role `orang_tua`.

**Satu-satunya item checklist Notion yang belum — itu hasil pecahan GPT, bukan requirement identity di docs:**

| Item Notion | Asal di docs | Keputusan MOD-01 |
|---|---|---|
| Membuat audit log dasar | Kata “audit” muncul terpisah: ERD §1.3 (jangan hapus histori operasional), PRD cedera/audit akses data sensitif, architecture face matching override. **Tidak ada** tabel `audit_logs`, endpoint, atau “activity log login” di ERD identity / API contract §5. | **Skip / out of scope.** Jangan mengarang tabel activity log. Audit akses medis & face matching menyusul modulnya (Sprint 9). |

**Bukan gap MOD-01:** kirim notifikasi Firebase, service worker PWA, dan event domain (pengumuman, tagihan, jadwal). Pengirim notifikasi menyusul saat modul notifikasi/pengumuman dikerjakan.

Tes: `tests/Feature/AuthTest.php`, `AuthIdentityTest.php`, `IdentityFoundationTest.php`, `PasswordResetApiTest.php`. Koleksi Bruno: `bruno/00-auth/`. Akun seed PWA: `pelatih@ssb.id` dan `siswa@ssb.id` (password `demo.Filament@2021!`). Jangan pakai `admin@filamentphp.com` untuk API.

Modul device session dan FCM token sempat ada lalu dihapus pada 2026-08-28 (migration `drop_device_sessions_table`). Jangan dihidupkan kembali tanpa keputusan baru.

Sprint 1 yang **belum** (domain, bukan auth): employees, coach profiles, students v2, student guardians.

### 4.2 Data Siswa dan Orang Tua

Data pemain meliputi biodata, tahun lahir, jenis kelamin, alamat, foto, status, tanggal bergabung, akun, data kesehatan dasar, dan kontak darurat.

Informasi orang tua/wali meliputi nama, hubungan, nomor telepon, email, kontak utama, kontak darurat, dan catatan. Informasi tersebut tidak memiliki kredensial login.

### 4.3 Kelompok Usia, Squad, dan Promosi

- Kelompok usia seperti U-10, U-12, dan U-14 ditentukan dari aturan tahun lahir.
- Squad adalah kelompok latihan aktual seperti U-14 A dan U-14 B.
- Siswa memiliki histori membership dengan tanggal mulai dan selesai.
- Squad dapat memiliki pelatih utama dan asisten.
- Sistem menyediakan preview promosi sebelum admin menyetujui perpindahan.
- Jadwal periode baru dapat dicopy sebagai draft dan disesuaikan.

Usia berjalan dihitung, bukan disimpan sebagai nilai permanen. Bila tanggal lahir lengkap diperlukan untuk dokumen legal, aturan kelompok tetap menggunakan tahun lahir.

#### 4.3.1 Status implementasi squad dan promosi (MOD-04-BE)

**Selesai di backend (2026-08-28).**

Tabel baru sesuai ERD §4: `training_periods`, `age_groups`, `squads`, `student_squad_memberships`, `coach_squad_assignments`. `students.birth_year` di-backfill dari `birthdate` karena aturan kelompok usia memakai tahun lahir.

Endpoint sesuai API contract §7: `GET /age-groups`, `GET /squads`, `GET /squads/{squad}`, `GET /squads/{squad}/players`, `GET /student/squads`, `GET /admin/promotions/preview`, `POST /admin/promotions`, `GET|POST /admin/squad-memberships`, `PATCH /admin/squad-memberships/{membership}`, `POST /admin/coach-squad-assignments`.

Aturan yang dijaga service:

| Aturan | Perilaku |
|---|---|
| Histori membership | Perpindahan menutup membership lama sebagai `transferred` dengan `ends_at`, tidak pernah menimpa atau menghapus. |
| Kapasitas squad | 409 `SQUAD_CAPACITY_FULL` bila `capacity` sudah terisi anggota aktif. Preview promosi juga melewati squad yang penuh. |
| Duplikasi membership | 409 `MEMBERSHIP_ALREADY_ACTIVE` bila siswa sudah aktif di squad tujuan. |
| Penugasan pelatih | 409 `HEAD_COACH_EXISTS` untuk pelatih utama kedua yang masih aktif; 409 `COACH_ALREADY_ASSIGNED` untuk pelatih yang sudah aktif di squad itu. |
| Promosi | `PlayerPromotionService::preview()` adalah dry run murni. `promote()` menjalankan preview dalam satu transaksi. |
| Idempotency | `POST /admin/promotions` wajib mengirim `idempotency_key`. Key yang sama mengembalikan run pertama tanpa promosi ulang. |

**Tambahan di luar ERD:** tabel `squad_promotion_runs` dibuat sebagai penyimpan idempotency key yang diwajibkan API contract §2. ERD §4 tidak menyediakan tempat untuk itu. Tabel ini hanya jejak eksekusi promosi, bukan entitas domain baru.

Permission baru: `staff.squad.view`, `staff.squad.manage`, `staff.promotion.manage`, `coach.squad.view`, `student.squad.view`.

Tes: `tests/Feature/Mod04SquadApiTest.php` dan `tests/Feature/SquadSeederTest.php`. Koleksi Bruno: `bruno/90-shared/squads/`, `bruno/10-student/04-squads/`, `bruno/30-admin/10-squads/`.

**Cara membuat data squad.** API contract §7 hanya mendefinisikan endpoint baca untuk age group dan squad, jadi belum ada cara membuat periode latihan, kelompok usia, dan squad lewat API maupun UI. Sementara ini pakai `database/seeders/SquadSeeder.php` (sudah dipanggil `DatabaseSeeder`, aman dijalankan ulang): satu periode aktif tahun berjalan, kelompok usia U-10/U-12/U-14, satu squad per kelompok, plus membership siswa aktif dan satu pelatih utama per squad. Seeder ini menormalkan `birth_year` siswa demo agar cocok dengan kelompok usianya. Jalankan sendiri dengan `php artisan db:seed --class=SquadSeeder`.

**Belum dikerjakan di MOD-04:** CRUD `training_periods`, `age_groups`, dan `squads` lewat API, Filament Resource untuk squad, dan copy jadwal periode baru sebagai draft (masuk modul jadwal). Tabel `batches` lama sengaja dibiarkan hidup berdampingan sampai modul jadwal pindah ke `squads`.

### 4.4 Personel dan Pelatih

Personel menjadi data induk. Pelatih memiliki profil kepelatihan yang terhubung ke personel yang sama, sehingga tidak ada duplikasi identitas.

Fitur meliputi data personal, jenis personel, status aktif, tanggal bergabung, spesialisasi, penugasan squad, dokumen, dan izin.

### 4.5 Jadwal dan Kalender

Jadwal menggunakan template mingguan berulang, bukan hanya record tanggal tunggal.

Contoh slot:

```text
Squad: U-14 A
Hari: Senin
Jam: 16:00–18:00
Lokasi: Lapangan Utama
Pelatih: Coach A
```

Sistem juga menangani sesi latihan aktual, libur, pembatalan, jadwal tambahan, perubahan lokasi, dan penggantian pelatih.

Bell schedule sekolah tidak digunakan. Jika dibutuhkan, istilah yang digunakan adalah `training slots` atau `slot waktu latihan`.

#### 4.5.1 Status implementasi jadwal (MOD-06-BE)

**Selesai di backend API (2026-08-29).** Tanpa Filament Resource.

Tabel baru: `training_schedule_templates`, `training_sessions`, `calendar_events`, `schedule_exceptions`. Tabel lama `schedules`/`attendances` (FK `batches`) **tidak dihapus** dan tetap dipakai Filament dashboard + `GET/POST /schedules`.

Logic:

| Aturan | Perilaku |
|---|---|
| Template → sesi | Pola mingguan (`day_of_week` 1–7 ISO). Create/update template generate 14 hari ke depan. Job `training-sessions:generate` harian 00:05, idempotent (unique template+tanggal). |
| Libur | `calendar_events.affects_training` melewati generate dan membatalkan sesi `scheduled` di rentang tanggal. |
| Exception | Satu endpoint, `type`: `cancel`, `reschedule`, `relocate`, `substitute_coach`, `extra_session`. |
| Konflik | 409 `SCHEDULE_SQUAD_OVERLAP` / `SCHEDULE_COACH_OVERLAP`. Tidak validasi overlap lokasi. |
| Event | Perubahan via exception/libur menulis notifikasi in-app. Generate rutin **tidak** spam notifikasi. FCM tidak dikirim. |
| Copy periode | Tidak masuk MOD-06. |

Permission: `staff.schedule.view`, `staff.schedule.manage`.

Tes: `tests/Feature/Mod06ScheduleApiTest.php`. Bruno: `bruno/10-student/05-schedules/`, `bruno/20-coach/08-training-schedules/`, `bruno/30-admin/12-schedules/`, `bruno/90-shared/training-schedules/`.

**Belum:** Filament, copy jadwal ke periode baru, migrasi data `schedules` lama, absensi pemain (MOD-07).

### 4.6 Absensi Pemain

- Pelatih membuka sesi latihan.
- Pemain dapat diabsen dengan barcode/QR.
- Pelatih dapat menginput atau mengoreksi secara manual.
- Status: hadir, terlambat, sakit, izin, alpa.
- Sistem menyimpan sumber, pencatat, waktu, dan catatan.
- Rekap tersedia untuk admin dan siswa.

#### 4.6.1 Status implementasi absensi pemain (MOD-07-BE)

**Selesai di backend API (2026-08-29).** Tanpa Filament Resource.

Tabel baru: `student_attendance_entries`. Tabel lama `attendances` (FK `schedules`/`batches`) **tidak dihapus**.

| Aturan | Perilaku |
|---|---|
| Siapa scan | Pelatih. QR = `student_id` (kartu, stiker, atau layar — bukan tiket sesi). |
| Roster | Membership aktif di squad sesi. Bukan anggota → 422 `ATTENDANCE_NOT_ON_ROSTER`. |
| Scan ulang | Unique `(training_session_id, student_id)` mengembalikan baris lama. Tidak ada tabel idempotency terpisah. |
| Manual dobel | 409 `ATTENDANCE_ALREADY_RECORDED`. Koreksi lewat PATCH. |
| Status | Pelatih pilih `hadir`/`terlambat`/`izin`/`sakit`/`alpa`. Server tidak hitung jam. |
| Sesi `cancelled` | 422 `ATTENDANCE_SESSION_CANCELLED`. |
| Sesi `completed` | Absen baru 422 `ATTENDANCE_SESSION_CLOSED`; PATCH koreksi tetap boleh. |
| Buka sesi | Implisit; tidak ada endpoint open. |

Permission: `student.attendance.view`, `coach.attendance.record`, `staff.attendance.view`, `staff.attendance.manage`.

Tes: `tests/Feature/Mod07AttendanceApiTest.php`. Bruno: `bruno/10-student/06-attendance/`, `bruno/20-coach/09-player-attendance/`, `bruno/30-admin/13-attendance/`.

**Belum:** Filament, absensi pegawai (selfie/GPS), migrasi data `attendances` lama.

### 4.7 Absensi Personel dan Pelatih

Flow awal dibuat sederhana:

1. User mengambil selfie.
2. User mengirim lokasi GPS.
3. Server memeriksa radius lokasi SSB.
4. Sistem melakukan face matching sederhana terhadap foto referensi.
5. Record menyimpan hasil, foto, lokasi, dan skor verifikasi.
6. Admin dapat melakukan koreksi/manual override.

Tidak ada kewajiban liveness detection kompleks pada fase awal.

### 4.8 Penilaian, Raport, dan Prestasi

Penilaian mendukung teknik, fisik, taktik, dan mental. Admin dapat mengatur template, indikator, bobot, periode, dan formula.

Raport dapat berupa:

- Report yang dihitung dari penilaian sistem.
- PDF raport yang di-upload admin.

Nilai yang telah dipublish tidak boleh berubah tanpa histori revisi. Recalculate dilakukan melalui preview dan menyimpan versi formula.

Prestasi meliputi jenis, nama, level, penyelenggara, tanggal, peringkat, sertifikat, dan pemain terkait.

### 4.9 Turnamen

- Admin membuat turnamen.
- Admin menentukan kelompok usia atau squad.
- Pemain dapat berstatus selected, reserve, invited, declined, atau withdrawn.
- Pemain terpilih menerima notifikasi pada akun siswa.
- Pelatih dapat melihat roster yang ditugaskan.
- Hasil pertandingan dapat dicatat.

### 4.10 PPDB dan Provisioning Akun

Landing page menyediakan tombol `Daftar Menjadi Pemain Baru`.

Tahap pendaftaran:

1. Data calon pemain.
2. Data orang tua/wali dan kontak.
3. Dokumen, kesehatan, pilihan kelompok, dan persetujuan.

Status pendaftaran:

- Draft
- Submitted
- Under review
- Selection scheduled
- Accepted
- Rejected
- Waitlisted
- Converted to player

Setelah accepted, sistem membuat data siswa dan akun siswa. Link aktivasi dikirim ke kontak orang tua/wali. Orang tua kemudian dapat menggunakan akun siswa sesuai kebijakan SSB.

### 4.11 Finance dan Beasiswa

Jenis tagihan mendukung sekali bayar, bulanan, tahunan, dan custom. Nominal dapat berbeda per siswa, squad, atau periode.

Fitur finance:

- Jenis tagihan.
- Aturan/tagihan recurring.
- Tagihan individual atau massal.
- Override nominal.
- Jatuh tempo.
- Payment attempt.
- Payment callback.
- Rekonsiliasi.
- Export.

Beasiswa mendukung gratis penuh, potongan persentase, dan potongan nominal tetap. Beasiswa dapat diterapkan ke jenis tagihan tertentu dan di-import secara massal melalui Excel.

### 4.12 Marketplace Internal PWA

Marketplace fase ini hanya tersedia bagi user yang sudah login di PWA:

- Siswa dapat membeli produk.
- Pelatih dapat membeli produk.
- Admin/petugas mengelola produk, stok, order, dan pickup melalui web atau PWA sesuai permission.

Flow:

```text
Login PWA → pilih produk → checkout → bayar → order disiapkan
→ datang ke lokasi SSB → tunjukkan kode pickup → order selesai
```

Tidak ada kurir, alamat pengiriman, atau delivery tracking.

### 4.13 Pengumuman dan Notifikasi

Pengumuman dapat ditargetkan ke seluruh siswa, kelompok usia, squad, pemain tertentu, personel, atau role tertentu. Notifikasi dapat dikirim in-app dan push.

### 4.14 Cedera dan Rujukan

Fitur meliputi laporan cedera, penanganan awal, tingkat keparahan, rumah sakit rekanan, rujukan, dokumen medis, status tindak lanjut, dan audit akses.

### 4.15 Izin

Tersedia izin siswa dan izin personel dengan alasan, rentang tanggal, lampiran, reviewer, status, dan catatan penolakan.

## 5. Kebutuhan Non-Fungsional

| Aspek | Ketentuan |
|---|---|
| Keamanan | Tenant scope, permission, signed file URL, audit data sensitif |
| Data anak | Akses siswa dibatasi pada data miliknya sendiri |
| Multi-device | Token Sanctum per login; tanpa manajemen session atau revoke per device |
| Biometrik sederhana | Foto selfie, GPS, face matching dasar, dan manual override |
| Privasi kesehatan | Cedera dan dokumen medis memiliki akses terbatas |
| Timezone | Simpan timestamp UTC; tampilkan timezone SSB yang dapat dikonfigurasi |
| Storage | File memakai private storage dan signed URL bila diperlukan |
| Performa | Target halaman utama kurang dari 3 detik pada koneksi 4G |
| PWA | Mendukung Android/iOS umum, offline state dasar, dan push notification |
| Skalabilitas | `tenant_id` disiapkan pada tabel domain tenant |

## 6. Tumpukan Teknologi

| Layer | Teknologi |
|---|---|
| Backend | Laravel + Filament |
| Database | PostgreSQL |
| PWA | Next.js atau client PWA yang disepakati tim |
| Auth | Laravel Sanctum |
| Storage | S3-compatible object storage |
| Payment | Provider yang disepakati client |
| Push | FCM |
| Export | Excel/PDF melalui proses sinkron atau queued job sesuai ukuran |

### 6.1 Menjalankan tes

`php artisan test` menjalankan seluruh suite: 631 tes, sekitar 30 detik.

**`tests/Feature` sebelumnya tidak pernah ikut jalan.** `phpunit.xml` hanya mendaftarkan satu testsuite yang menunjuk `tests/Filament`, jadi `php artisan test` dan `composer test:pest` diam-diam melewati seluruh 159 tes di `tests/Feature` — termasuk semua tes API MOD-01, MOD-03, dan MOD-04. Tes-tes itu hanya jalan kalau path-nya disebut eksplisit. Testsuite `Feature` sekarang ditambahkan ke `phpunit.xml`. Kalau menambah direktori tes baru, daftarkan juga di situ.

**Batas memori.** Suite butuh lebih dari default PHP CLI 128M karena tes Filament mem-boot Livewire dan merender halaman penuh; sebelumnya mati di tengah jalan dengan `Allowed memory size of 134217728 bytes exhausted`. Sekarang dinaikkan ke 1G lewat `<ini name="memory_limit" value="1G"/>` di `phpunit.xml` dan `--memory-limit=1G` di script `test:phpstan`. Menambahkan `-d memory_limit=...` ke `php artisan test` tidak berpengaruh karena Pest jalan sebagai proses PHP terpisah.

**Wajib `npm install && npm run build` setelah pull.** Enam tes panel Filament gagal dengan `Unable to locate file in Vite manifest: resources/js/ssb-tour.js` kalau asset belum dibuild. `resources/js/ssb-tour.js` mengimpor `driver.js` yang sudah ada di `package.json` tapi tidak ikut terpasang sampai `npm install` dijalankan.

**Kegagalan yang tersisa dan sudah diketahui (bukan MOD-04, untuk dev 1 / PIC starter kit).**

| Tes | Masalah |
|---|---|
| `Feature/AdminLoginPageTest` | Mengharapkan teks `Masuk` di `/login`, tapi copy itu tidak ada di `resources/views/filament/auth/layout/login.blade.php`. Tes dan view tidak sinkron. |
| `Feature/SsbDashboardWidgetsTest` | Mengharapkan teks `Data aktual database` di widget, string itu tidak ada di source mana pun selain tesnya sendiri. |
| `Feature/Infrastructure/S3StorageTest` | Menembak storage S3 sungguhan, jadi bergantung kredensial dan jaringan. Bukan kegagalan kode. |
| `Filament/Resources/Shop/Orders/Pages/EditOrderTest` | RichEditor menyimpan `Updated order notes`, tes mengharapkan `<p>Updated order notes</p>`. Milik demo Shop bawaan starter kit; kemungkinan perubahan perilaku RichEditor di Filament v5. Perlu diputuskan: perbaiki ekspektasinya, atau buang demo Shop kalau tidak dipakai. |

## 7. Backlog Sprint Awal

### Sprint 0 — Discovery

- Glossary.
- Role matrix.
- Aturan tahun lahir dan promosi.
- Flow barcode.
- Flow face matching sederhana.
- Flow multi-device.
- Flow PPDB.
- Flow finance.
- Flow marketplace internal.
- Flow cedera.

### Sprint 1 — Identity dan ERD Foundation

**Identity API selesai** (users, roles/permissions, Sanctum token, tenant settings). Lihat §4.1.1.

Masih backlog domain:

- Employees.
- Coach profiles.
- Students (skema v2).
- Student guardians.

### Sprint 2 — Pemain dan Squad

- Age groups.
- Squads.
- Membership historis.
- Coach assignments.
- Promotion preview.
- PPDB.
- Pembuatan akun siswa.

### Sprint 3 — Jadwal dan Kalender

- Recurring schedules.
- Training sessions.
- Calendar events.
- Schedule exceptions.
- Jadwal siswa dan pelatih.

### Sprint 4 — Absensi

- Barcode.
- Manual attendance.
- Absensi personel.
- Selfie.
- GPS radius.
- Face matching dasar.
- Rekap dan export.

### Sprint 5 — PWA Core

- Login PWA (backend sudah ada; client PWA belum).
- Profile.
- Jadwal.
- Notifikasi in-app, lalu registrasi token FCM dan **kirim** push (keduanya belum ada di backend).
- Bahasa.
- Permission-based navigation.

### Sprint 6 — Penilaian dan Prestasi

- Assessment template.
- Bulk scoring.
- Formula.
- Recalculate.
- Publish report.
- Upload PDF.
- Prestasi.

### Sprint 7 — Finance dan Beasiswa

- Jenis tagihan.
- Tagihan siswa/squad.
- Recurring billing.
- Manual override.
- Payment.
- Beasiswa.
- Import Excel.

### Sprint 8 — Marketplace Internal PWA

- Produk.
- Varian.
- Stok.
- Cart.
- Checkout.
- Pembayaran.
- Order status.
- Pickup code.
- Verifikasi pickup.

### Sprint 9 — Cedera dan Turnamen

- Laporan cedera.
- Rumah sakit rekanan.
- Rujukan.
- Tournament roster.
- Pemain terpilih.
- Call-up notification.

### Sprint 10 — QA dan UAT

- Permission testing.
- Multi-device testing.
- Tenant scope.
- Payment testing.
- Pickup testing.
- Data kesehatan.
- API testing.
- UAT admin, pelatih, dan siswa.

---

*Dokumen ini adalah hasil brainstorming. Identity backend (MOD-01-BE) sudah diimplementasi; modul domain berikutnya mengikuti urutan di §7 dan `docs/architecture.md`.*
