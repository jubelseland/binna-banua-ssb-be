# API Contract — SIMS-SSB

**Versi:** 2.0 (hasil brainstorming)<br>
**Status:** Draft untuk review<br>
**Base path:** `/api/v1`<br>
**Referensi:** `docs/PRD_SIMS-SSB.md`, `docs/ERD_SIMS-SSB.md`, `docs/architecture.md`

Nama endpoint pada dokumen ini adalah rancangan awal untuk disepakati sebelum implementasi.

---

## 1. Konvensi Umum

| Aspek | Ketentuan |
|---|---|
| Auth | Bearer token Laravel Sanctum |
| Content type | JSON; upload file memakai multipart/form-data |
| Versioning | Breaking change menaikkan versi `/v2` |
| Timezone | Simpan UTC; tampilkan timezone tenant |
| Tenant scope | Diambil dari user/token, bukan dari request client |
| Pagination | `page`, `per_page`, `sort`, filter ter-whitelist |
| Idempotency | Wajib untuk attendance scan, payment, order, pickup, dan promotion |
| Bahasa | Client dapat mengirim `Accept-Language: id` atau `en` |

Semua endpoint terautentikasi harus memvalidasi tenant dan permission. Client tidak boleh bebas mengirim `tenant_id` untuk mengakses tenant lain.

## 2. Role dan Akses API

| Role | API PWA | Keterangan |
|---|---:|---|
| `admin` | Tidak | Operasi utama melalui Web/Filament |
| `admin_staff` | Ya | Modul staff sesuai permission |
| `admin_finance` | Ya | Modul finance sesuai permission |
| `admin_*` | Ya | Modul custom sesuai permission |
| `pelatih` | Ya | Aktivitas lapangan |
| `siswa` | Ya | Data milik sendiri |

Tidak ada role `orang_tua` dan tidak ada endpoint parent.

## 3. Struktur Response

### 3.1 Sukses

```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": {},
  "meta": null
}
```

### 3.2 Error

```json
{
  "success": false,
  "message": "Data yang dikirim tidak valid",
  "error_code": "VALIDATION_ERROR",
  "errors": {
    "birth_year": ["Tahun lahir wajib diisi"]
  }
}
```

### 3.3 Status Error

| Status | Penggunaan |
|---:|---|
| 200 | GET, PUT, PATCH sukses |
| 201 | POST membuat resource |
| 204 | DELETE tanpa body |
| 400 | Payload malformed |
| 401 | Token tidak ada/invalid |
| 403 | Tidak memiliki permission |
| 404 | Resource tidak ditemukan atau di luar tenant |
| 409 | Duplikasi atau konflik state |
| 422 | Validasi gagal |
| 429 | Rate limit |
| 500 | Error internal tanpa stack trace |
| 502 | Provider eksternal gagal |

Error code minimum:

- `VALIDATION_ERROR`
- `UNAUTHENTICATED`
- `FORBIDDEN_ROLE`
- `FORBIDDEN_PERMISSION`
- `RESOURCE_NOT_FOUND`
- `DUPLICATE_ENTRY`
- `CONFLICT_STATE`
- `PAYMENT_GATEWAY_ERROR`
- `INTERNAL_ERROR`

## 4. Pagination

```text
GET /api/v1/students?page=2&per_page=20&sort=-created_at&status=active
```

Default `per_page` adalah 15 dan maksimum 100.

```json
{
  "success": true,
  "message": "Data siswa berhasil diambil",
  "data": [],
  "meta": {
    "current_page": 2,
    "per_page": 20,
    "total": 87,
    "last_page": 5
  },
  "links": {
    "first": "/api/v1/students?page=1",
    "last": "/api/v1/students?page=5",
    "prev": "/api/v1/students?page=1",
    "next": "/api/v1/students?page=3"
  }
}
```

## 5. Auth

| Method | Endpoint | Role |
|---|---|---|
| POST | `/auth/login` | Publik |
| POST | `/auth/logout` | Semua user login |
| GET | `/auth/me` | Semua user login |
| POST | `/auth/forgot-password` | Publik |
| POST | `/auth/reset-password` | Publik |

Field `login` menerima username atau email. `device_name` dan `platform` tidak lagi dikirim.
Setiap login membuat token Sanctum biasa, sehingga akun tetap dapat login dari banyak perangkat.
Logout hanya mencabut token yang sedang digunakan. Tidak ada manajemen session atau revoke token per device.

Contoh login:

```json
{
  "login": "siswa.demo",
  "password": "rahasia"
}
```

Response login minimal:

```json
{
  "token": "sanctum-token",
  "user": {},
  "roles": ["siswa"],
  "permissions": ["student.schedule.view", "marketplace.order.create"],
  "profiles": {
    "student": {},
    "employee": null,
    "coach": null
  }
}
```

## 6. Profil Siswa

| Method | Endpoint | Role |
|---|---|---|
| GET | `/student/me` | Siswa |
| PATCH | `/student/me` | Siswa |
| PATCH | `/student/me/password` | Siswa |
| GET | `/student/dashboard` | Siswa |
| GET | `/student/guardians` | Siswa |
| PATCH | `/student/guardians/{guardian}` | Siswa, sesuai permission |

Data orang tua hanya berupa informasi kontak dan tidak menghasilkan token login.

## 7. Kelompok Usia, Squad, dan Promosi

### 7.1 Read API PWA

| Method | Endpoint | Role |
|---|---|---|
| GET | `/age-groups` | User berpermission |
| GET | `/squads` | User berpermission |
| GET | `/squads/{squad}` | User berpermission |
| GET | `/squads/{squad}/players` | Pelatih/staff berpermission |
| GET | `/student/squads` | Siswa |

### 7.2 Admin API/Action

| Method | Endpoint | Role |
|---|---|---|
| GET | `/admin/promotions/preview` | Admin/permission |
| POST | `/admin/promotions` | Admin/permission |
| GET | `/admin/squad-memberships` | Admin/staff |
| PATCH | `/admin/squad-memberships/{membership}` | Admin/staff |
| POST | `/admin/coach-squad-assignments` | Admin/staff |

Promosi menghasilkan preview dan membership baru; histori lama tidak ditimpa.

## 8. Jadwal, Sesi, dan Kalender

| Method | Endpoint | Role |
|---|---|---|
| GET | `/student/schedules/today` | Siswa |
| GET | `/student/schedules/day` | Siswa |
| GET | `/student/schedules/week` | Siswa |
| GET | `/coach/schedules/today` | Pelatih |
| GET | `/coach/schedules/day` | Pelatih |
| GET | `/coach/schedules/week` | Pelatih |
| GET | `/staff/schedules` | Staff berpermission |
| GET | `/training-sessions/{session}` | User terkait |
| GET | `/calendar-events` | User terkait |
| GET | `/admin/schedule-templates` | Admin/permission |
| POST | `/admin/schedule-templates` | Admin/permission |
| PATCH | `/admin/schedule-templates/{template}` | Admin/permission |
| GET | `/admin/schedule-exceptions` | Admin/permission |
| POST | `/admin/schedule-exceptions` | Admin/permission |
| PATCH | `/admin/schedule-exceptions/{exception}` | Admin/permission |
| POST | `/admin/calendar-events` | Admin/permission |
| PATCH | `/admin/calendar-events/{event}` | Admin/permission |

Jadwal recurring disimpan sebagai template dan menghasilkan sesi aktual. Calendar event serta exception harus ikut diproses pada response jadwal.

`GET /admin/schedule-templates` dan `POST/PATCH /admin/calendar-events` ditambahkan di MOD-06 agar staff bisa membuat libur dan Bruno bisa mengisi ID tanpa tinker. Endpoint lama `GET/POST /schedules` (tabel `schedules`/`batches`) tetap hidup; klien PWA baru harus memakai path di tabel ini.

## 9. Absensi Pemain

| Method | Endpoint | Role |
|---|---|---|
| GET | `/student/attendance/summary` | Siswa |
| GET | `/student/attendance/history` | Siswa |
| GET | `/coach/training-sessions/today` | Pelatih |
| GET | `/coach/training-sessions/{session}/roster` | Pelatih |
| POST | `/coach/training-sessions/{session}/attendance/manual` | Pelatih |
| POST | `/coach/training-sessions/{session}/attendance/scan` | Pelatih |
| PATCH | `/coach/attendance/{attendance}` | Pelatih/admin berpermission |
| GET | `/admin/attendance/summary` | Admin/staff |
| GET | `/admin/attendance/export` | Admin/staff |

Scan harus idempotent dan server memvalidasi bahwa siswa adalah anggota squad sesi tersebut.

MOD-07: QR payload adalah `student_id` (pelatih yang scan; sesi di URL). Idempotensi scan = unique `(training_session_id, student_id)`, tanpa `idempotency_key` terpisah. Sesi `cancelled` menolak absen baru. Endpoint lama `POST /schedules/{id}/attendances/bulk` dan `GET /reports/attendance/export` tetap hidup; klien PWA baru memakai path di tabel ini. `GET /coach/training-sessions/today` terpisah dari `GET /coach/schedules/today`.

## 10. Absensi Personel dan Pelatih

| Method | Endpoint | Role |
|---|---|---|
| GET | `/staff/me/attendance/today` | Staff/pelatih |
| POST | `/staff/me/attendance/check-in` | Staff/pelatih |
| POST | `/staff/me/attendance/check-out` | Staff/pelatih |
| GET | `/staff/me/attendance/history` | Staff/pelatih |
| GET | `/admin/employee-attendance` | Admin/staff berpermission |
| GET | `/admin/employee-attendance/export` | Admin/staff |

Payload check-in/out:

```json
{
  "latitude": -3.3,
  "longitude": 114.6,
  "accuracy": 12.5,
  "selfie": "multipart-file",
  "idempotency_key": "device-generated-key"
}
```

Server melakukan pemeriksaan radius dan face matching sederhana. Tidak ada liveness detection kompleks pada fase awal.

## 11. Penilaian, Raport, dan Prestasi

| Method | Endpoint | Role |
|---|---|---|
| GET | `/student/skill-assessments` | Siswa |
| GET | `/student/player-reports` | Siswa |
| GET | `/student/player-reports/{report}/download` | Siswa |
| GET | `/coach/assessment-templates` | Pelatih |
| POST | `/coach/assessments/bulk` | Pelatih |
| PATCH | `/coach/assessments/{assessment}` | Pelatih |
| POST | `/admin/player-reports/{report}/recalculate` | Admin/permission |
| POST | `/admin/player-reports/{report}/publish` | Admin/permission |
| GET | `/student/achievements` | Siswa |
| GET | `/student/achievements/{achievement}` | Siswa |
| GET | `/student/achievements/{achievement}/certificate` | Siswa |

## 12. Turnamen

| Method | Endpoint | Role |
|---|---|---|
| GET | `/student/tournaments` | Siswa |
| GET | `/student/tournament-callups` | Siswa |
| POST | `/student/tournament-callups/{callup}/confirm` | Siswa |
| GET | `/coach/tournaments` | Pelatih |
| GET | `/coach/tournaments/{tournament}/roster` | Pelatih |
| POST | `/admin/tournaments` | Admin/permission |
| POST | `/admin/tournaments/{tournament}/roster` | Admin/permission |
| PATCH | `/admin/tournament-rosters/{roster}` | Admin/permission |
| POST | `/coach/tournaments/{tournament}/matches/{match}/result` | Pelatih |

Notifikasi pemain terpilih hanya ditujukan kepada akun siswa yang ada pada roster.

## 13. PPDB

| Method | Endpoint | Role |
|---|---|---|
| POST | `/public/player-registrations` | Publik |
| GET | `/public/player-registrations/{number}/status` | Publik dengan token/status key |
| POST | `/public/player-registrations/{registration}/documents` | Pendaftar |
| GET | `/admin/player-registrations` | Admin/staff |
| GET | `/admin/player-registrations/{registration}` | Admin/staff |
| PATCH | `/admin/player-registrations/{registration}/status` | Admin/staff |
| POST | `/admin/player-registrations/{registration}/convert` | Admin |

Endpoint publik PPDB wajib rate limited, memvalidasi file, dan tidak mengembalikan data pendaftar lain.

## 14. Finance dan Beasiswa

| Method | Endpoint | Role |
|---|---|---|
| GET | `/student/bills` | Siswa |
| GET | `/student/bills/{bill}` | Siswa |
| POST | `/student/bills/{bill}/payment-attempts` | Siswa |
| GET | `/student/bills/{bill}/receipt` | Siswa |
| GET | `/finance/bills` | Finance/admin |
| POST | `/finance/bills` | Finance/admin |
| POST | `/finance/bills/generate` | Finance/admin |
| PATCH | `/finance/bills/{bill}` | Finance/admin |
| GET | `/finance/payments` | Finance/admin |
| POST | `/payments/webhook/{provider}` | Sistem/provider |
| GET | `/finance/scholarship-categories` | Finance/admin |
| POST | `/finance/scholarship-categories` | Finance/admin |
| GET | `/finance/student-scholarships` | Finance/admin |
| POST | `/finance/student-scholarships` | Finance/admin |
| POST | `/finance/student-scholarships/import` | Finance/admin |

Jenis tagihan mendukung sekali bayar, bulanan, tahunan, dan custom. Nominal yang sudah masuk tagihan tidak berubah karena perubahan konfigurasi berikutnya.

## 15. Marketplace Internal PWA

Marketplace fase utama hanya dapat digunakan oleh user yang login di PWA. Buyer yang didukung adalah siswa dan pelatih.

| Method | Endpoint | Role |
|---|---|---|
| GET | `/marketplace/categories` | Siswa/pelatih |
| GET | `/marketplace/products` | Siswa/pelatih |
| GET | `/marketplace/products/{product}` | Siswa/pelatih |
| POST | `/marketplace/orders` | Siswa/pelatih |
| GET | `/marketplace/orders` | Siswa/pelatih |
| GET | `/marketplace/orders/{order}` | Pemilik order |
| GET | `/marketplace/orders/{order}/pickup-code` | Pemilik order |
| GET | `/staff/marketplace/orders` | Staff berpermission |
| PATCH | `/staff/marketplace/orders/{order}/status` | Staff berpermission |
| POST | `/staff/marketplace/orders/{order}/verify-pickup` | Staff berpermission |

Tidak ada endpoint marketplace publik pada fase ini. Persiapan katalog/booking publik dijelaskan pada `docs/MARKETPLACE_PUBLIC_PICKUP_BRIEF.md`.

Order memakai payment dan pickup, bukan shipping.

## 16. Cedera dan Rujukan

| Method | Endpoint | Role |
|---|---|---|
| POST | `/coach/injuries` | Pelatih |
| GET | `/coach/injuries` | Pelatih terkait |
| GET | `/staff/injuries` | Staff/admin berpermission |
| GET | `/staff/injuries/{injury}` | Staff/admin berpermission |
| POST | `/staff/injuries/{injury}/referrals` | Staff/admin |
| PATCH | `/staff/injury-referrals/{referral}` | Staff/admin |
| GET | `/admin/partner-hospitals` | Admin/staff |
| POST | `/admin/partner-hospitals` | Admin/staff |

Detail medis tidak boleh terbuka untuk seluruh user. Akses siswa terhadap data cedera ditentukan secara eksplisit saat implementasi.

## 17. Pengumuman dan Notifikasi

| Method | Endpoint | Role |
|---|---|---|
| GET | `/announcements` | User terkait |
| GET | `/announcements/{announcement}` | User terkait |
| GET | `/notifications` | Semua user login |
| GET | `/notifications/unread-count` | Semua user login |
| POST | `/notifications/mark-all-read` | Semua user login |
| PATCH | `/notifications/{notification}/read` | Pemilik notifikasi |
| POST | `/admin/announcements` | Admin/permission |
| PATCH | `/admin/announcements/{announcement}` | Admin/permission |
| POST | `/admin/announcements/{announcement}/publish` | Admin/permission |

Audience announcement dapat berupa seluruh siswa, kelompok usia, squad, pemain tertentu, personel, atau role tertentu.

## 18. Izin

| Method | Endpoint | Role |
|---|---|---|
| GET | `/student/leaves` | Siswa |
| POST | `/student/leaves` | Siswa |
| PATCH | `/student/leaves/{leave}/cancel` | Siswa |
| GET | `/staff/leaves` | Staff/pelatih |
| POST | `/staff/leaves` | Staff/pelatih |
| PATCH | `/staff/leaves/{leave}/cancel` | Pemilik izin |
| GET | `/admin/leaves` | Admin/staff |
| PATCH | `/admin/leaves/{leave}/approve` | Admin/staff |
| PATCH | `/admin/leaves/{leave}/reject` | Admin/staff |

## 19. Export

Export untuk data besar sebaiknya memakai queued job:

```text
POST /admin/exports
GET  /admin/exports
GET  /admin/exports/{export}/download
```

Export harus menerapkan tenant scope, permission, filter, dan masa berlaku file.

## 20. Penghapusan Endpoint Lama

Endpoint berikut tidak dilanjutkan ke kontrak baru:

- `/violations`
- `/parent-students`
- Endpoint login orang tua.
- Endpoint parent PWA.
- Endpoint marketplace publik fase utama.

Endpoint lama `/batches` dan `/coaches` akan digantikan atau diperluas dengan konsep `age-groups`, `squads`, `employees`, dan `coach-profiles`.

## 21. Catatan Keamanan

- Semua resource dibatasi tenant dan permission.
- Siswa hanya melihat resource miliknya sendiri.
- Token multi-device dikelola terpisah.
- Barcode scan wajib idempotent.
- Payment webhook wajib memverifikasi signature.
- Payment dan order tidak boleh diubah hanya dari client.
- Pickup hanya dapat diverifikasi oleh petugas berpermission.
- Foto selfie dan dokumen medis private secara default.
- Endpoint PPDB publik diberi rate limit.
- File download memakai signed URL bila mengandung data sensitif.

---

*Dokumen ini adalah kontrak API rancangan awal. Endpoint dan payload final dikunci setelah ERD dan role matrix disetujui.*
