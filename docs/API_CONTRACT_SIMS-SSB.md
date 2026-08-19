# API Contract — SIMS-SSB

Versi 1.0 · Referensi: `docs/PRD_SIMS-SSB.md` & `docs/ERD_SIMS-SSB.md` v1.0 · Base path: `/api/v1`

---

## 1. Konvensi Umum

| Aspek | Ketentuan |
|---|---|
| Base URL | `https://api.simsssb.id/api/v1` (staging: `https://staging-api.simsssb.id/api/v1`) |
| Autentikasi | Bearer token via Laravel Sanctum, header `Authorization: Bearer {token}` |
| Content-Type | `application/json` untuk semua request/response (upload file pakai `multipart/form-data`) |
| Versioning | Prefix path `/v1`. Breaking change → naikkan ke `/v2`, bukan overwrite |
| Timezone | Semua timestamp disimpan & dikirim dalam UTC (ISO 8601), konversi timezone dilakukan di frontend |
| Tenant scoping | Fase 1: tenant_id di-resolve otomatis dari user yang login (tidak perlu dikirim di request). Fase 2: bisa ditambah header `X-Tenant-Id` tanpa mengubah struktur endpoint |

---

## 2. Arsitektur Backend: Service-Repository Pattern

Struktur folder yang disarankan agar controller tetap tipis dan logic bisnis terpusat & testable:

```
app/
├── Http/
│   ├── Controllers/Api/V1/      # Hanya orkestrasi request -> service -> response
│   ├── Requests/                # Form Request, validasi input per endpoint
│   └── Resources/                # API Resource, transformasi output JSON
├── Services/                     # Business logic (mis. StudentService, PaymentService)
├── Repositories/
│   ├── Contracts/                # Interface (mis. StudentRepositoryInterface)
│   └── Eloquent/                 # Implementasi Eloquent (mis. EloquentStudentRepository)
├── Models/
└── Providers/
    └── RepositoryServiceProvider.php  # Binding interface -> implementasi
```

**Alur satu request tipikal:**

```
Route -> Controller -> FormRequest (validasi)
      -> Service (business logic, transaksi, orkestrasi antar repository)
      -> Repository (query builder / Eloquent, satu repository per model)
      -> Model
Controller <- Service <- data
Controller -> API Resource (transformasi output) -> Response JSON
```

**Contoh binding interface (RepositoryServiceProvider):**

```php
public function register(): void
{
    $this->app->bind(
        StudentRepositoryInterface::class,
        EloquentStudentRepository::class
    );
}
```

**Prinsip:**
- Controller **tidak boleh** memanggil Model/Eloquent langsung — selalu lewat Service.
- Service **tidak boleh** tahu detail query — selalu lewat Repository (interface, bukan implementasi konkret), supaya gampang di-mock saat unit test dan gampang diganti data source-nya nanti (relevan untuk fase multi-tenant/read-replica).
- Validasi request selalu di Form Request class, bukan di controller/service.
- Transformasi output selalu lewat API Resource, jangan `return $model` mentah — supaya format response konsisten dan field sensitif (mis. password_hash) tidak ikut ter-expose.

---

## 3. Format Response Standar

### 3.1 Success Response

```json
{
  "success": true,
  "message": "Data siswa berhasil diambil",
  "data": { "id": "uuid", "name": "Contoh Siswa" },
  "meta": null
}
```

- `message` selalu ada, dalam Bahasa Indonesia, singkat, siap ditampilkan ke UI.
- `data` bisa berupa object (single resource) atau array (collection).
- `meta` diisi untuk pagination (lihat bagian 4), `null` jika tidak relevan.

### 3.2 Error Response

```json
{
  "success": false,
  "message": "Data yang dikirim tidak valid",
  "error_code": "VALIDATION_ERROR",
  "errors": {
    "email": ["Email wajib diisi", "Format email tidak valid"],
    "birthdate": ["Tanggal lahir wajib diisi"]
  }
}
```

- `errors` hanya muncul untuk error validasi (422). Untuk error lain, `errors` bernilai `null`.
- `error_code` selalu ada — dipakai frontend untuk logic khusus (mis. redirect ke login saat `UNAUTHENTICATED`), sementara `message` untuk ditampilkan ke user.

### 3.3 HTTP Status Code Convention

| Kode | Kapan dipakai |
|---|---|
| 200 | Sukses GET/PUT/PATCH |
| 201 | Sukses POST (resource baru dibuat) |
| 204 | Sukses DELETE (tanpa body) |
| 400 | Bad request umum (mis. payload malformed) |
| 401 | Belum login / token invalid |
| 403 | Sudah login tapi tidak punya akses (role tidak sesuai) |
| 404 | Resource tidak ditemukan |
| 422 | Validasi gagal |
| 429 | Rate limit terlampaui |
| 500 | Server error (tidak boleh expose stack trace ke client) |

### 3.4 Error Code Reference (contoh)

| error_code | Status | Keterangan |
|---|---|---|
| `VALIDATION_ERROR` | 422 | Input tidak lolos validasi |
| `UNAUTHENTICATED` | 401 | Token tidak ada/kedaluwarsa |
| `FORBIDDEN_ROLE` | 403 | Role tidak berhak akses endpoint ini |
| `RESOURCE_NOT_FOUND` | 404 | ID tidak ditemukan/bukan milik tenant ini |
| `DUPLICATE_ENTRY` | 409 | Data unik sudah ada (mis. email dobel) |
| `PAYMENT_GATEWAY_ERROR` | 502 | Gagal komunikasi ke Midtrans/Xendit |
| `INTERNAL_ERROR` | 500 | Error tak terduga di server |

---

## 4. Pagination Standar

Semua endpoint list menggunakan cursor sederhana berbasis Laravel `paginate()`, dengan query param:

`GET /students?page=2&per_page=20&sort=-created_at&status=active`

| Param | Default | Keterangan |
|---|---|---|
| `page` | 1 | Halaman ke- |
| `per_page` | 15 | Maks 100 |
| `sort` | `-created_at` | Prefix `-` untuk descending |
| filter lain | - | Sesuai kolom yang di-whitelist per endpoint, mis. `status`, `batch_id` |

**Format response list:**

```json
{
  "success": true,
  "message": "Data siswa berhasil diambil",
  "data": [ { "id": "uuid-1" }, { "id": "uuid-2" } ],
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

---

## 5. Konvensi Penamaan Endpoint

- Resource plural, kebab-case untuk multi-kata: `/skill-assessments`, bukan `/skillAssessments`.
- Nested resource untuk relasi kuat: `/students/{studentId}/attendances`.
- Action non-CRUD pakai verb sebagai sub-path: `/invoices/generate`, `/payments/{id}/refund`.
- Semua endpoint (kecuali `/auth/login`) wajib membawa Bearer token dan otomatis ter-scope ke tenant milik user.

---

## 6. Daftar Endpoint per Modul

### 6.1 Auth
| Method | Endpoint | Deskripsi | Role |
|---|---|---|---|
| POST | `/auth/login` | Login, return token | Publik |
| POST | `/auth/logout` | Revoke token aktif | Semua |
| GET | `/auth/me` | Profil user yang login | Semua |
| POST | `/auth/forgot-password` | Kirim link/OTP reset | Publik |
| POST | `/auth/reset-password` | Set password baru | Publik |

### 6.2 Users
| Method | Endpoint | Deskripsi | Role |
|---|---|---|---|
| GET | `/users` | List user (filter by role) | Admin |
| POST | `/users` | Buat user baru | Admin |
| PUT | `/users/{id}` | Update user | Admin |
| PATCH | `/users/{id}/deactivate` | Nonaktifkan akun | Admin |

### 6.3 Students
| Method | Endpoint | Deskripsi | Role |
|---|---|---|---|
| GET | `/students` | List siswa (filter batch, status) | Admin, Pelatih |
| POST | `/students` | Tambah siswa | Admin |
| GET | `/students/{id}` | Detail siswa | Admin, Pelatih, Ortu (anak sendiri), Siswa (diri sendiri) |
| PUT | `/students/{id}` | Update data siswa | Admin |
| DELETE | `/students/{id}` | Soft delete siswa | Admin |
| GET | `/students/{id}/attendances` | Riwayat absensi siswa | Admin, Pelatih, Ortu, Siswa |
| GET | `/students/{id}/skill-assessments` | Riwayat penilaian skill | Admin, Pelatih, Ortu, Siswa |
| GET | `/students/{id}/tournament-results` | Riwayat hasil turnamen | Admin, Pelatih, Ortu, Siswa |

### 6.4 Coaches & Batches
| Method | Endpoint | Deskripsi | Role |
|---|---|---|---|
| GET / POST | `/coaches` | List / tambah pelatih | Admin |
| PUT | `/coaches/{id}` | Update pelatih | Admin |
| GET / POST | `/batches` | List / tambah kelompok usia | Admin |
| PUT | `/batches/{id}` | Update batch | Admin |

### 6.5 Schedules & Attendances
| Method | Endpoint | Deskripsi | Role |
|---|---|---|---|
| GET / POST | `/schedules` | List / buat jadwal latihan | Admin, Pelatih |
| PUT | `/schedules/{id}` | Update jadwal | Admin, Pelatih |
| GET | `/schedules/{id}/attendances` | Daftar absensi per sesi | Admin, Pelatih |
| POST | `/schedules/{id}/attendances/bulk` | Input absensi sekaligus untuk satu sesi | Pelatih |

### 6.6 Skill Assessments
| Method | Endpoint | Deskripsi | Role |
|---|---|---|---|
| GET / POST | `/skill-assessments` | List / input penilaian | Admin, Pelatih |
| PUT | `/skill-assessments/{id}` | Update penilaian | Pelatih (miliknya) |

### 6.7 Violations (Pelanggaran)
| Method | Endpoint | Deskripsi | Role |
|---|---|---|---|
| GET | `/violations` | List pelanggaran (ter-scope: ortu hanya lihat anaknya) | Admin, Pelatih, Ortu (terbatas) |
| POST | `/violations` | Catat pelanggaran baru | Admin, Pelatih |
| PUT | `/violations/{id}` | Update status/tindak lanjut | Admin |
| — | — | **Catatan:** endpoint ini tidak pernah diekspos ke role Siswa sama sekali (bukan cuma dibatasi filter) | — |

### 6.8 Invoices & Payments
| Method | Endpoint | Deskripsi | Role |
|---|---|---|---|
| GET | `/invoices` | List tagihan | Admin, Ortu (miliknya) |
| POST | `/invoices/generate` | Generate tagihan bulanan massal | Admin |
| POST | `/invoices/{id}/checkout` | Buat transaksi ke payment gateway, return redirect/VA info | Ortu |
| POST | `/payments/webhook/{gateway}` | Callback dari Midtrans/Xendit (server-to-server, verifikasi signature) | Sistem (bukan user) |
| GET | `/payments` | Riwayat transaksi | Admin, Ortu (miliknya) |

### 6.9 Tournaments
| Method | Endpoint | Deskripsi | Role |
|---|---|---|---|
| GET / POST | `/tournaments` | List / buat turnamen | Admin |
| POST | `/tournaments/{id}/participants` | Assign siswa ke turnamen | Admin |
| POST | `/tournaments/{id}/results` | Input hasil pertandingan | Admin, Pelatih |
| GET | `/tournaments/{id}/results` | Lihat hasil | Semua role terkait |

### 6.10 Notifications
| Method | Endpoint | Deskripsi | Role |
|---|---|---|---|
| GET | `/notifications` | List notifikasi milik user login | Semua |
| PATCH | `/notifications/{id}/read` | Tandai sudah dibaca | Semua |

---

## 7. Contoh Request/Response

**Login**

```
POST /auth/login
{ "email": "admin@ssb.id", "password": "rahasia123" }
```
```json
{
  "success": true,
  "message": "Login berhasil",
  "data": {
    "token": "1|abcdef...",
    "user": { "id": "uuid", "name": "Admin SSB", "role": "admin" }
  }
}
```

**Catat pelanggaran (kasus bullying)**

```
POST /violations
{
  "student_id": "uuid-pelaku",
  "victim_student_id": "uuid-korban",
  "category": "bullying",
  "severity": "sedang",
  "incident_date": "2026-08-10",
  "description": "Insiden ejekan verbal saat sesi latihan sore"
}
```
```json
{
  "success": true,
  "message": "Pelanggaran berhasil dicatat",
  "data": { "id": "uuid", "status": "dalam_proses" }
}
```

**Validasi gagal**

```json
{
  "success": false,
  "message": "Data yang dikirim tidak valid",
  "error_code": "VALIDATION_ERROR",
  "errors": {
    "incident_date": ["Tanggal kejadian wajib diisi"]
  }
}
```

---

## 8. Catatan Keamanan Khusus

- Endpoint `/violations/*` selalu difilter berdasarkan `tenant_id` + role: Ortu hanya bisa GET data di mana `student_id` atau `victim_student_id` cocok dengan anak mereka (via tabel `parent_student`), tidak pernah bisa melihat data siswa lain.
- Endpoint `/payments/webhook/{gateway}` wajib verifikasi signature dari payment gateway sebelum memproses — jangan percaya payload tanpa verifikasi, untuk mencegah pemalsuan status "lunas".
- Role `siswa` tidak pernah mendapat akses ke endpoint `/violations/*` dalam bentuk apa pun, sesuai ketentuan privasi di PRD.
