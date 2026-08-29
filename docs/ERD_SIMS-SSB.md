# ERD & Spesifikasi Skema Database — SIMS-SSB

**Versi:** 2.0 (hasil brainstorming)<br>
**Status:** Draft untuk review — belum menjadi migration<br>
**Database target:** PostgreSQL<br>
**Referensi:** `docs/PRD_SIMS-SSB.md`, `docs/architecture.md`, `docs/API_CONTRACT_SIMS-SSB.md`

---

## 1. Prinsip Desain

1. Seluruh tabel domain SSB memiliki `tenant_id` atau memiliki parent yang tervalidasi dalam tenant yang sama.
2. Primary key tabel domain menggunakan UUID.
3. Histori operasional tidak dihapus secara fisik bila masih diperlukan untuk audit.
4. `birth_year` menjadi sumber aturan kelompok usia. Usia berjalan selalu dihitung, bukan disimpan permanen.
5. Kelompok usia, squad, dan membership adalah tiga konsep berbeda.
6. Template jadwal mingguan dipisahkan dari sesi latihan aktual.
7. Tagihan menyimpan snapshot nominal dan diskon saat diterbitkan agar histori tidak berubah.
8. Akun orang tua tidak disediakan. Orang tua disimpan sebagai informasi pada `student_guardians`.
9. Akun siswa dapat memiliki banyak device session.
10. Data cedera, dokumen medis, dan foto absensi memiliki akses serta retensi terbatas.
11. Marketplace fase utama hanya melalui PWA terautentikasi. Struktur order disiapkan agar kelak dapat menerima booking publik, sesuai `docs/MARKETPLACE_PUBLIC_PICKUP_BRIEF.md`.
12. Marketplace selalu pickup; tidak ada alamat pengiriman, kurir, atau delivery tracking.

## 2. Identity, Tenant, dan Permission

### 2.1 `tenants`

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| name | varchar(150) | NOT NULL |
| slug | varchar(150) | UNIQUE |
| address | text | NULL |
| phone | varchar(30) | NULL |
| email | varchar(150) | NULL |
| logo_path | varchar(255) | NULL |
| status | varchar(20) | DEFAULT active |

### 2.2 `tenant_settings`

Konfigurasi satu SSB.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK, UNIQUE |
| latitude | decimal(10,7) | NULL |
| longitude | decimal(11,7) | NULL |
| attendance_radius_meters | unsigned integer | NULL |
| timezone | varchar(64) | DEFAULT Asia/Makassar |
| primary_color | varchar(16) | NULL |
| secondary_color | varchar(16) | NULL |
| portal_url | varchar(255) | NULL |
| attendance_face_matching_enabled | boolean | DEFAULT true |

### 2.3 `users`

Akun login admin, personel, pelatih, dan siswa.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| name | varchar(150) | NOT NULL |
| username | varchar(150) | UNIQUE, NULL |
| email | varchar(150) | NULL |
| phone | varchar(30) | NULL |
| password | varchar(255) | NOT NULL |
| avatar_path | varchar(255) | NULL |
| is_active | boolean | DEFAULT true |
| last_login_at | timestamp | NULL |

Tidak ada kolom role tunggal sebagai sumber otorisasi utama.

### 2.4 `roles`, `permissions`, `user_roles`, `role_permissions`

Role awal:

- `admin`
- `admin_staff`
- `admin_finance`
- `admin_operations`
- `admin_health`
- `admin_tournament`
- `pelatih`
- `siswa`

Permission menentukan akses aksi dan modul. `admin` memiliki seluruh permission web, tetapi tidak mendapat PWA.

## 3. Pemain dan Orang Tua

### 3.1 `students`

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| user_id | uuid | FK, UNIQUE, NULL sebelum provisioning |
| player_number | varchar(50) | UNIQUE per tenant, NULL |
| name | varchar(150) | NOT NULL |
| birth_year | smallint | NOT NULL |
| gender | varchar(20) | NULL |
| address | text | NULL |
| photo_path | varchar(255) | NULL |
| join_date | date | NOT NULL |
| status | varchar(20) | active/inactive/alumni |
| medical_notes | text | NULL, akses terbatas |

### 3.2 `student_guardians`

Informasi orang tua/wali tanpa akun.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| student_id | uuid | FK |
| name | varchar(150) | NOT NULL |
| relation | varchar(30) | ayah/ibu/wali/lainnya |
| phone | varchar(30) | NULL |
| email | varchar(150) | NULL |
| is_primary_contact | boolean | DEFAULT false |
| is_emergency_contact | boolean | DEFAULT false |
| notes | text | NULL |

Tidak ada `user_id` pada tabel ini.

### 3.3 `employees` dan `coach_profiles`

`employees` adalah data induk personel. `coach_profiles` hanya menyimpan atribut khusus pelatih.

`employees`:

- id, tenant_id, user_id
- employee_number
- full_name
- employee_type
- phone
- address
- birth_date atau birth_year bila diperlukan
- join_date
- employment_status
- is_active

`coach_profiles`:

- id, tenant_id, employee_id
- specialization
- license_number
- coaching_notes

## 4. Periode, Kelompok Usia, dan Squad

### 4.1 `training_periods`

Pengganti konsep tahun ajaran/semester sekolah.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| name | varchar(100) | NOT NULL |
| start_date | date | NOT NULL |
| end_date | date | NOT NULL |
| is_active | boolean | DEFAULT false |

### 4.2 `age_groups`

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| code | varchar(20) | U-10, U-12, U-14 |
| name | varchar(100) | NOT NULL |
| min_birth_year | smallint | NULL |
| max_birth_year | smallint | NULL |
| is_active | boolean | DEFAULT true |

### 4.3 `squads`

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| age_group_id | uuid | FK |
| training_period_id | uuid | FK |
| name | varchar(100) | NOT NULL |
| capacity | unsigned integer | NULL |
| status | varchar(20) | active/inactive |

### 4.4 `student_squad_memberships`

Histori penempatan pemain.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| student_id | uuid | FK |
| squad_id | uuid | FK |
| starts_at | date | NOT NULL |
| ends_at | date | NULL |
| status | varchar(20) | active/ended/transferred |
| notes | text | NULL |

### 4.5 `coach_squad_assignments`

Mendukung pelatih utama dan asisten.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| squad_id | uuid | FK |
| coach_profile_id | uuid | FK |
| assignment_type | varchar(20) | head/assistant |
| starts_at | date | NOT NULL |
| ends_at | date | NULL |

### 4.6 `squad_promotion_runs`

Jejak eksekusi promosi. Dibuat di MOD-04 karena API contract §2 mewajibkan idempotency untuk promotion, sedangkan §4 tidak menyediakan tempat menyimpan key-nya. Bukan entitas domain; jangan dipakai untuk logika selain guard idempotency dan audit ringan.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| training_period_id | uuid | FK |
| executed_by | uuid | NULL, user pelaksana |
| idempotency_key | varchar(100) | UNIQUE bersama tenant_id |
| effective_date | date | NOT NULL |
| promoted_count | unsigned integer | DEFAULT 0 |
| summary | json | NULL |

## 5. Jadwal, Kalender, dan Absensi

### 5.1 `training_schedule_templates`

Jadwal mingguan berulang.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| training_period_id | uuid | FK |
| squad_id | uuid | FK |
| coach_profile_id | uuid | FK |
| day_of_week | smallint | 1–7 |
| start_time | time | NOT NULL |
| end_time | time | NOT NULL |
| location | varchar(150) | NULL |
| starts_on | date | NOT NULL |
| ends_on | date | NULL |
| is_active | boolean | DEFAULT true |

### 5.2 `training_sessions`

Sesi nyata yang dapat diabsen.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| schedule_template_id | uuid | FK, NULL |
| squad_id | uuid | FK |
| coach_profile_id | uuid | FK, NULL |
| session_date | date | NOT NULL |
| start_time | time | NOT NULL |
| end_time | time | NOT NULL |
| location | varchar(150) | NULL |
| status | varchar(20) | scheduled/cancelled/completed |
| notes | text | NULL |

Unique: `(schedule_template_id, session_date)` agar generate idempotent. Sesi tambahan (`extra_session`) punya `schedule_template_id` NULL.

### 5.3 `calendar_events`

Event umum dan libur. `squad_id` NULL berlaku untuk seluruh tenant.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| squad_id | uuid | FK, NULL |
| type | varchar(20) | holiday/event |
| title | varchar(150) | NOT NULL |
| starts_on | date | NOT NULL |
| ends_on | date | NOT NULL |
| affects_training | boolean | DEFAULT false |
| notes | text | NULL |

Bila `affects_training = true`, generator tidak membuat sesi pada tanggal itu dan sesi `scheduled` yang sudah ada dibatalkan.

### 5.3b `schedule_exceptions`

Perubahan terhadap template atau sesi. Bukan pengganti `training_sessions`; sesi tetap sumber kebenaran untuk absensi.

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| schedule_template_id | uuid | FK, NULL |
| training_session_id | uuid | FK, NULL |
| squad_id | uuid | FK, NULL |
| coach_profile_id | uuid | FK, NULL |
| type | varchar(30) | cancel/reschedule/relocate/substitute_coach/extra_session |
| applies_on | date | NOT NULL |
| start_time | time | NULL |
| end_time | time | NULL |
| location | varchar(150) | NULL |
| status | varchar(20) | pending/applied |
| notes | text | NULL |

### 5.4 `student_attendance_entries`

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| training_session_id | uuid | FK |
| student_id | uuid | FK |
| status | varchar(20) | hadir/terlambat/sakit/izin/alpa |
| source | varchar(20) | barcode/manual/coach/admin |
| checked_at | timestamp | NULL |
| recorded_by | uuid | FK users |
| notes | text | NULL |

Unique: `training_session_id + student_id` (scan ulang mengembalikan baris yang sama; absen manual kedua ditolak).

Sesi `cancelled` tidak menerima absen baru. `source` `barcode` = scan identitas siswa, `manual` = tap roster.

### 5.5 `employee_attendance_entries`

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| employee_id | uuid | FK |
| attendance_date | date | NOT NULL |
| check_in_at | timestamp | NULL |
| check_out_at | timestamp | NULL |
| check_in_selfie_path | varchar(255) | NULL |
| check_out_selfie_path | varchar(255) | NULL |
| check_in_latitude | decimal(10,7) | NULL |
| check_in_longitude | decimal(11,7) | NULL |
| check_out_latitude | decimal(10,7) | NULL |
| check_out_longitude | decimal(11,7) | NULL |
| face_match_score | decimal(5,2) | NULL |
| verification_status | varchar(20) | verified/rejected/manual |
| notes | text | NULL |

## 6. Penilaian, Raport, dan Prestasi

### 6.1 `assessment_templates`

Menyimpan template berdasarkan kelompok usia atau periode.

### 6.2 `assessment_criteria`

Menyimpan kategori dan indikator seperti teknik, fisik, taktik, dan mental.

### 6.3 `player_assessments` dan `player_assessment_scores`

`player_assessments` menyimpan pemain, pelatih, template, periode, tanggal, status, dan formula version.
`player_assessment_scores` menyimpan indikator, score, weight, dan notes.

### 6.4 `player_reports`

Menyimpan report hasil generate atau file upload.

Field utama:

- student_id
- training_period_id
- report_type (`generated`/`uploaded`)
- file_path
- status (`draft`/`published`)
- formula_version
- published_at
- published_by

### 6.5 `achievement_types` dan `player_achievements`

Menyimpan jenis prestasi, nama, level, penyelenggara, tanggal, peringkat, sertifikat, dan pemain terkait.

## 7. Turnamen

### 7.1 `tournaments`

Menyimpan nama, lokasi, periode, kelompok usia, status, sumber eksternal, dan catatan.

### 7.2 `tournament_teams`

Tim/squad SSB yang mengikuti turnamen.

### 7.3 `tournament_rosters`

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| tournament_id | uuid | FK |
| tournament_team_id | uuid | FK, NULL |
| student_id | uuid | FK |
| selection_status | varchar(20) | selected/reserve/invited/declined/withdrawn |
| jersey_number | varchar(10) | NULL |
| position | varchar(30) | NULL |
| selected_at | timestamp | NULL |
| selected_by | uuid | FK users, NULL |

### 7.4 `tournament_matches` dan `tournament_results`

Menyimpan lawan, tanggal, skor, hasil, peringkat, dan catatan pertandingan.

## 8. PPDB dan Akun Siswa

### 8.1 `player_registrations`

Menyimpan data calon pemain, kontak orang tua, pilihan kelompok, status proses, catatan review, dan waktu submission.

### 8.2 `registration_documents`

Menyimpan dokumen pendaftaran secara private dengan tipe, path, nama file, ukuran, dan status verifikasi.

Saat status menjadi `accepted`, proses domain membuat `students`, `users` role `siswa`, dan link aktivasi dalam satu alur yang dapat diaudit.

## 9. Finance dan Beasiswa

### 9.1 `bill_types`

Field utama:

- name
- code
- default_amount
- category
- billing_cycle (`one_time`/`monthly`/`annual`/`custom`)
- is_active
- description

### 9.2 `billing_rules` dan `student_fee_overrides`

Menentukan nominal recurring berdasarkan siswa, kelompok usia, squad, atau periode. Override menyimpan nominal khusus siswa.

### 9.3 `finance_bills`

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| student_id | uuid | FK |
| bill_type_id | uuid | FK |
| training_period_id | uuid | FK, NULL |
| period_key | varchar(20) | NULL |
| title | varchar(150) | NOT NULL |
| original_amount | decimal(14,2) | NOT NULL |
| discount_amount | decimal(14,2) | DEFAULT 0 |
| amount_due | decimal(14,2) | NOT NULL |
| issued_at | timestamp | NOT NULL |
| due_date | date | NOT NULL |
| status | varchar(20) | draft/issued/paid/overdue/cancelled |
| notes | text | NULL |

### 9.4 Beasiswa

Tabel:

- `scholarship_categories`
- `scholarship_category_bill_types`
- `student_scholarships`

Manfaat dapat berupa gratis penuh, persentase, atau nominal tetap. Nominal manfaat disnapshot ke tagihan.

### 9.5 `finance_payment_attempts` dan `finance_payments`

Menyimpan provider, channel, reference, nominal, status, expiry, callback payload, fee, paid_at, dan settled_at.

## 10. Marketplace Internal PWA dan Future Public Booking

### 10.1 `marketplace_categories`, `marketplace_products`, `marketplace_variants`

Menyimpan katalog, SKU, harga, foto, ukuran/varian, status aktif, dan informasi stok.

### 10.2 `pickup_locations` dan `location_stocks`

Disiapkan untuk satu lokasi SSB pada fase awal dan beberapa lapak pada fase publik.

### 10.3 `stock_movements`

Menyimpan stok masuk, reservasi, pengurangan, pembatalan reservasi, dan koreksi stok.

### 10.4 `marketplace_orders`

| Kolom | Tipe | Constraint |
|---|---|---|
| id | uuid | PK |
| tenant_id | uuid | FK |
| order_number | varchar(50) | UNIQUE |
| buyer_user_id | uuid | FK, NULL untuk future guest booking |
| buyer_name | varchar(150) | NOT NULL |
| buyer_phone | varchar(30) | NOT NULL |
| pickup_location_id | uuid | FK |
| source | varchar(20) | pwa/public |
| total_amount | decimal(14,2) | NOT NULL |
| status | varchar(30) | pending_payment/paid/preparing/ready_for_pickup/completed/cancelled/refunded |
| expires_at | timestamp | NULL |
| notes | text | NULL |

Fase utama hanya mengizinkan `source = pwa` dan `buyer_user_id` wajib. Future public booking dapat memakai `source = public` dan guest identity.

### 10.5 `marketplace_order_items`, `marketplace_payments`, dan `pickup_confirmations`

Order item menyimpan snapshot nama produk, varian, harga, dan quantity.
Pickup confirmation menyimpan kode pickup, waktu pengambilan, penerima, petugas verifikasi, dan bukti jika diperlukan.

## 11. Cedera dan Rujukan

### 11.1 `injuries`

Menyimpan pemain, sesi, pelapor, waktu, lokasi, jenis cedera, severity, penanganan awal, status, dan catatan.

### 11.2 `partner_hospitals`

Menyimpan nama rumah sakit, kontak, alamat, jam layanan, status kerja sama, dan catatan.

### 11.3 `injury_referrals`

Menyimpan injury, rumah sakit, tanggal rujukan, status, pengantar, dokumen, dan follow-up.

## 12. Pengumuman dan Notifikasi

### 12.1 `announcements` dan `announcement_targets`

Pengumuman memiliki creator, title, content, status publish, waktu mulai/selesai, attachment, serta target all, age group, squad, student, employee, atau role.

### 12.2 `notifications`

Notifikasi terhubung ke `user_id`, type, title, message, data JSON, channel, read_at, dan sent_at.
Notifikasi pemain terpilih hanya dibuat untuk user siswa terkait.

## 13. Diagram Relasi Konseptual

```mermaid
erDiagram
  TENANTS ||--|| TENANT_SETTINGS : configures
  TENANTS ||--o{ USERS : owns
  USERS ||--o{ USER_ROLES : has
  ROLES ||--o{ USER_ROLES : assigned
  ROLES ||--o{ ROLE_PERMISSIONS : grants
  USERS ||--o| STUDENTS : student_account
  USERS ||--o| EMPLOYEES : employee_account
  EMPLOYEES ||--o| COACH_PROFILES : coach_profile
  STUDENTS ||--o{ STUDENT_GUARDIANS : has

  TENANTS ||--o{ TRAINING_PERIODS : owns
  TRAINING_PERIODS ||--o{ SQUADS : contains
  AGE_GROUPS ||--o{ SQUADS : categorizes
  STUDENTS ||--o{ STUDENT_SQUAD_MEMBERSHIPS : joins
  SQUADS ||--o{ STUDENT_SQUAD_MEMBERSHIPS : contains
  COACH_PROFILES ||--o{ COACH_SQUAD_ASSIGNMENTS : receives
  SQUADS ||--o{ COACH_SQUAD_ASSIGNMENTS : has

  SQUADS ||--o{ TRAINING_SCHEDULE_TEMPLATES : schedules
  TRAINING_SCHEDULE_TEMPLATES ||--o{ TRAINING_SESSIONS : generates
  TRAINING_SESSIONS ||--o{ STUDENT_ATTENDANCE_ENTRIES : records
  STUDENTS ||--o{ STUDENT_ATTENDANCE_ENTRIES : attends
  EMPLOYEES ||--o{ EMPLOYEE_ATTENDANCE_ENTRIES : checks_in

  STUDENTS ||--o{ PLAYER_ASSESSMENTS : assessed
  PLAYER_ASSESSMENTS ||--o{ PLAYER_ASSESSMENT_SCORES : contains
  STUDENTS ||--o{ PLAYER_REPORTS : receives
  STUDENTS ||--o{ PLAYER_ACHIEVEMENTS : earns

  TOURNAMENTS ||--o{ TOURNAMENT_ROSTERS : selects
  STUDENTS ||--o{ TOURNAMENT_ROSTERS : participates
  TOURNAMENTS ||--o{ TOURNAMENT_MATCHES : schedules

  STUDENTS ||--o{ FINANCE_BILLS : billed
  FINANCE_BILLS ||--o{ FINANCE_PAYMENT_ATTEMPTS : attempts
  FINANCE_BILLS ||--o{ FINANCE_PAYMENTS : receives
  STUDENTS ||--o{ STUDENT_SCHOLARSHIPS : receives

  USERS ||--o{ MARKETPLACE_ORDERS : places
  MARKETPLACE_ORDERS ||--o{ MARKETPLACE_ORDER_ITEMS : contains
  MARKETPLACE_ORDERS ||--o{ MARKETPLACE_PAYMENTS : paid_by
  MARKETPLACE_ORDERS ||--o| PICKUP_CONFIRMATIONS : collected
  PICKUP_LOCATIONS ||--o{ MARKETPLACE_ORDERS : serves

  STUDENTS ||--o{ INJURIES : has
  INJURIES ||--o{ INJURY_REFERRALS : referred
  PARTNER_HOSPITALS ||--o{ INJURY_REFERRALS : receives

  USERS ||--o{ NOTIFICATIONS : receives
  ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_TARGETS : targets
```

## 14. Urutan Migrasi yang Disarankan

1. Tenant settings, users, roles, permissions.
2. Employees, coach profiles, students, student guardians.
3. Training periods, age groups, squads, memberships, coach assignments.
4. Schedule templates, sessions, calendar, exceptions, attendance.
5. PPDB dan provisioning akun siswa.
6. Assessments, reports, achievements, tournaments.
7. Finance, billing, scholarships, payments.
8. Marketplace PWA, stock, orders, pickup.
9. Injuries, referrals, announcements, notifications.

---

*Dokumen ini adalah rancangan konseptual. Nama tabel dan kolom dikunci setelah review domain dan belum menjadi migration.*
