# ERD & Spesifikasi Skema Database — SIMS-SSB

**Versi:** 1.0 (Fase 1 / MVP) · **Database:** PostgreSQL · **Referensi:** `docs/PRD_SIMS-SSB.md`

---

## 1. Prinsip Desain Skema

- Hampir seluruh tabel inti menyertakan kolom `tenant_id` sejak fase 1, meski bernilai satu SSB. Ini fondasi utama agar upgrade ke multi-tenant di fase 2 tidak memerlukan migrasi skema besar — cukup mengaktifkan mekanisme pemilihan/isolasi tenant di level aplikasi.
- Tabel `VIOLATIONS` memiliki dua foreign key terpisah ke `STUDENTS` (`student_id` sebagai pelaku, `victim_student_id` sebagai korban) untuk mendukung pencatatan kasus bullying di mana penanganan pelaku dan korban perlu dibedakan.
- Tabel `TOURNAMENTS` bersifat self-referencing (`parent_tournament_id`) untuk mendukung struktur kompetisi berjenjang (zona → provinsi → nasional) seperti pola Liga TopSkor, tanpa perlu tabel tambahan di kemudian hari.
- Semua primary key menggunakan **UUID** (bukan auto-increment integer) agar aman lintas tenant dan tidak membocorkan jumlah data saat sistem publik-facing di fase 2.
- Kolom `created_at`/`updated_at` disertakan default di semua tabel (konvensi Laravel), tidak dituliskan berulang di setiap skema di bawah.
- Soft delete (`deleted_at`) direkomendasikan pada `STUDENTS`, `COACHES`, dan `INVOICES` agar data historis tidak hilang saat penghapusan — penting untuk audit.

---

## 2. Detail Skema per Tabel

### 2.1 TENANTS
Merepresentasikan satu SSB. Di fase 1 hanya satu baris data, kolom profil publik sudah disiapkan untuk direktori fase 2.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | Identitas unik tenant/SSB |
| name | varchar(150) | NOT NULL | Nama SSB |
| slug | varchar(150) | UNIQUE | Identifier URL-friendly, disiapkan untuk halaman publik fase 2 |
| address | text | NULL | Alamat SSB |
| phone | varchar(20) | NULL | Kontak SSB |
| email | varchar(150) | NULL | Email kontak SSB |
| logo_url | varchar(255) | NULL | Path logo di object storage (S3) |
| description | text | NULL | Deskripsi/profil SSB, untuk showcase publik fase 2 |
| is_public | boolean | DEFAULT false | Menentukan apakah profil tampil di direktori publik (aktif fase 2) |
| status | varchar(20) | DEFAULT active | active / suspended |

### 2.2 USERS
Akun login lintas role. Terhubung ke satu `STUDENTS` atau satu `COACHES`, atau berperan sebagai orang tua via `PARENT_STUDENT`.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tenant_id | uuid | FK -> TENANTS.id | Isolasi data per tenant |
| name | varchar(150) | NOT NULL | - |
| email | varchar(150) | UNIQUE, NULL | Boleh kosong jika login via nomor HP |
| phone | varchar(20) | UNIQUE, NULL | Digunakan juga untuk notifikasi WhatsApp |
| password_hash | varchar(255) | NOT NULL | - |
| role | varchar(20) | NOT NULL | admin / pelatih / orang_tua / siswa |
| avatar_url | varchar(255) | NULL | - |
| is_active | boolean | DEFAULT true | - |

### 2.3 STUDENTS
Data siswa/pemain. Akun dibuat oleh admin saat pendaftaran (lihat PRD bagian Asumsi), untuk semua kategori usia.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tenant_id | uuid | FK -> TENANTS.id | - |
| user_id | uuid | FK -> USERS.id, NULL | Akun login siswa (dibuat admin saat pendaftaran) |
| batch_id | uuid | FK -> BATCHES.id | Kelompok usia/batch siswa saat ini |
| name | varchar(150) | NOT NULL | - |
| birthdate | date | NOT NULL | Menentukan kategori usia (KU) |
| gender | varchar(10) | NOT NULL | - |
| address | text | NULL | - |
| photo_url | varchar(255) | NULL | - |
| join_date | date | NOT NULL | - |
| status | varchar(20) | DEFAULT active | active / inactive / alumni |

### 2.4 PARENT_STUDENT
Penghubung orang tua/wali dengan siswa — mendukung satu siswa punya lebih dari satu wali, dan satu orang tua punya lebih dari satu anak.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| user_id | uuid | FK -> USERS.id | Akun orang tua/wali |
| student_id | uuid | FK -> STUDENTS.id | - |
| relation | varchar(30) | NULL | ayah / ibu / wali |
| is_primary_contact | boolean | DEFAULT true | Penerima utama notifikasi & kredensial awal akun siswa |

### 2.5 COACHES
Data pelatih.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tenant_id | uuid | FK -> TENANTS.id | - |
| user_id | uuid | FK -> USERS.id | - |
| name | varchar(150) | NOT NULL | - |
| specialization | varchar(100) | NULL | mis. kiper, teknik dasar, fisik |
| phone | varchar(20) | NULL | - |
| join_date | date | NULL | - |

### 2.6 BATCHES
Kelompok/rombongan latihan berdasarkan kategori usia.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tenant_id | uuid | FK -> TENANTS.id | - |
| coach_id | uuid | FK -> COACHES.id, NULL | Pelatih penanggung jawab utama |
| name | varchar(100) | NOT NULL | mis. "KU-10 Pagi" |
| age_category | varchar(20) | NOT NULL | KU-8, KU-10, KU-12, dst |
| description | text | NULL | - |

### 2.7 SCHEDULES
Jadwal sesi latihan per batch.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| batch_id | uuid | FK -> BATCHES.id | - |
| coach_id | uuid | FK -> COACHES.id, NULL | Pelatih pengampu sesi |
| session_date | date | NOT NULL | - |
| start_time | time | NOT NULL | - |
| end_time | time | NOT NULL | - |
| location | varchar(150) | NULL | - |
| notes | text | NULL | - |

### 2.8 ATTENDANCES
Absensi siswa per sesi jadwal. Diinput pelatih dari PWA di lapangan.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| schedule_id | uuid | FK -> SCHEDULES.id | - |
| student_id | uuid | FK -> STUDENTS.id | - |
| status | varchar(20) | NOT NULL | hadir / izin / sakit / alpa |
| note | text | NULL | - |
| recorded_by | uuid | FK -> USERS.id | Pelatih yang input |
| recorded_at | timestamp | DEFAULT now() | - |

### 2.9 SKILL_ASSESSMENTS
Penilaian perkembangan skill siswa oleh pelatih.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tenant_id | uuid | FK -> TENANTS.id | - |
| student_id | uuid | FK -> STUDENTS.id | - |
| coach_id | uuid | FK -> COACHES.id | - |
| assessment_date | date | NOT NULL | - |
| category | varchar(30) | NOT NULL | teknik / fisik / taktik / mental |
| score | smallint | NOT NULL | Skala disepakati saat implementasi |
| notes | text | NULL | - |

### 2.10 VIOLATIONS
Pencatatan pelanggaran/insiden disiplin, termasuk kasus bullying. **Tidak pernah diakses role siswa, di semua kategori usia.**

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tenant_id | uuid | FK -> TENANTS.id | - |
| student_id | uuid | FK -> STUDENTS.id, NULL | Siswa sebagai pelaku |
| victim_student_id | uuid | FK -> STUDENTS.id, NULL | Siswa sebagai korban (khusus bullying) |
| category | varchar(30) | NOT NULL | indisipliner / bullying / etika_sportivitas |
| severity | varchar(10) | NOT NULL | ringan / sedang / berat |
| incident_date | date | NOT NULL | - |
| description | text | NOT NULL | - |
| action_taken | text | NULL | Tindak lanjut/sanksi |
| status | varchar(20) | DEFAULT dalam_proses | dalam_proses / selesai |
| reported_by | uuid | FK -> USERS.id | - |
| visibility | varchar(20) | DEFAULT private | Selalu private; tidak pernah tampil publik |

### 2.11 INVOICES
Tagihan SPP bulanan per siswa.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tenant_id | uuid | FK -> TENANTS.id | - |
| student_id | uuid | FK -> STUDENTS.id | - |
| period | varchar(7) | NOT NULL | Format YYYY-MM |
| amount | decimal(12,2) | NOT NULL | - |
| due_date | date | NOT NULL | - |
| status | varchar(20) | DEFAULT unpaid | unpaid / paid / overdue |

### 2.12 PAYMENTS
Log transaksi pembayaran, terpisah dari status tagihan untuk audit.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| invoice_id | uuid | FK -> INVOICES.id | - |
| gateway_ref | varchar(100) | NULL | ID transaksi dari Midtrans/Xendit |
| method | varchar(30) | NULL | VA / e-wallet / QRIS / kartu |
| amount | decimal(12,2) | NOT NULL | - |
| status | varchar(20) | NOT NULL | pending / success / failed |
| paid_at | timestamp | NULL | - |
| raw_response | jsonb | NULL | Payload mentah dari payment gateway |

### 2.13 TOURNAMENTS
Event turnamen. Self-referencing untuk struktur berjenjang di masa depan.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tenant_id | uuid | FK -> TENANTS.id | - |
| parent_tournament_id | uuid | FK -> TOURNAMENTS.id, NULL | Struktur zona/nasional di fase lanjutan |
| name | varchar(150) | NOT NULL | - |
| location | varchar(150) | NULL | - |
| age_category | varchar(20) | NULL | - |
| start_date | date | NOT NULL | - |
| end_date | date | NULL | - |
| description | text | NULL | - |
| external_source | varchar(50) | NULL | mis. "LTS", disiapkan untuk integrasi eksternal fase 2 |
| status | varchar(20) | DEFAULT upcoming | upcoming / ongoing / completed |

### 2.14 TOURNAMENT_PARTICIPANTS
Siswa yang terdaftar mengikuti suatu turnamen.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tournament_id | uuid | FK -> TOURNAMENTS.id | - |
| student_id | uuid | FK -> STUDENTS.id | - |
| team_name | varchar(100) | NULL | Opsional, jika didaftarkan per tim |

### 2.15 TOURNAMENT_RESULTS
Ringkasan hasil pertandingan/turnamen per siswa.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tournament_id | uuid | FK -> TOURNAMENTS.id | - |
| student_id | uuid | FK -> STUDENTS.id | - |
| match_date | date | NULL | - |
| opponent | varchar(100) | NULL | - |
| result | varchar(10) | NULL | menang / kalah / seri |
| ranking | varchar(30) | NULL | mis. "Juara 1", "8 besar" |
| notes | text | NULL | Catatan performa individu |

### 2.16 NOTIFICATIONS
Notifikasi in-app maupun WhatsApp ke pengguna.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | uuid | PK | - |
| tenant_id | uuid | FK -> TENANTS.id | - |
| user_id | uuid | FK -> USERS.id | - |
| type | varchar(30) | NOT NULL | pengumuman / tagihan / absensi / turnamen / pelanggaran |
| title | varchar(150) | NOT NULL | - |
| message | text | NOT NULL | - |
| channel | varchar(20) | NOT NULL | in_app / whatsapp |
| is_read | boolean | DEFAULT false | - |
| sent_at | timestamp | DEFAULT now() | - |

---

## 3. Diagram Relasi (Mermaid)

Bisa langsung dirender di GitHub/GitLab/editor yang mendukung Mermaid.

```mermaid
erDiagram
  TENANTS ||--o{ USERS : memiliki
  TENANTS ||--o{ STUDENTS : memiliki
  TENANTS ||--o{ COACHES : memiliki
  TENANTS ||--o{ BATCHES : memiliki
  TENANTS ||--o{ TOURNAMENTS : memiliki
  USERS ||--o| STUDENTS : "akun siswa"
  USERS ||--o| COACHES : "akun pelatih"
  USERS ||--o{ PARENT_STUDENT : "sbg ortu"
  STUDENTS ||--o{ PARENT_STUDENT : "punya ortu"
  BATCHES ||--o{ STUDENTS : berisi
  COACHES ||--o{ BATCHES : membina
  BATCHES ||--o{ SCHEDULES : punya
  SCHEDULES ||--o{ ATTENDANCES : punya
  STUDENTS ||--o{ ATTENDANCES : hadir
  STUDENTS ||--o{ SKILL_ASSESSMENTS : dinilai
  COACHES ||--o{ SKILL_ASSESSMENTS : menilai
  STUDENTS ||--o{ VIOLATIONS : "pelaku/korban"
  STUDENTS ||--o{ INVOICES : ditagih
  INVOICES ||--o{ PAYMENTS : dibayar
  TOURNAMENTS ||--o{ TOURNAMENT_PARTICIPANTS : diikuti
  STUDENTS ||--o{ TOURNAMENT_PARTICIPANTS : ikut
  TOURNAMENTS ||--o{ TOURNAMENT_RESULTS : hasil
  STUDENTS ||--o{ TOURNAMENT_RESULTS : hasil
  TOURNAMENTS ||--o{ TOURNAMENTS : "sub-turnamen"
```

---

## 4. Catatan Migrasi ke Fase 2 (Multi-Tenant)

- Karena `tenant_id` sudah ada di semua tabel inti, aktivasi multi-tenant di fase 2 terutama perubahan di level aplikasi (middleware scoping, UI pemilihan/pendaftaran tenant baru), bukan perubahan skema.
- Kolom `is_public`, `description`, dan `logo_url` pada `TENANTS` sudah tersedia sejak fase 1 sehingga admin dapat mulai mengisi data profil SSB lebih awal.
- Kolom `external_source` pada `TOURNAMENTS` disiapkan sebagai titik integrasi jika kerja sama dengan Liga TopSkor berkembang menjadi integrasi data/API.
- Struktur `parent_tournament_id` memungkinkan turnamen internal dan turnamen berjenjang (zona/nasional) hidup dalam tabel yang sama tanpa duplikasi model data.

---

*— Akhir dokumen —*
