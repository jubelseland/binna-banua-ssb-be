# Arsitektur Backend — SIMS-SSB

**Versi:** 2.0 (hasil brainstorming)<br>
**Status:** Draft untuk review

Dokumen ini menjelaskan batas domain dan pola teknis yang menjadi acuan setelah PRD dan ERD disetujui.

## 1. Batas Domain

SIMS-SSB memiliki domain berikut:

```text
Identity & Access
Player Lifecycle
People & Coaching
Training Schedule
Attendance
Assessment & Reports
Tournament
PPDB
Finance
Marketplace Pickup
Injury & Referral
Announcement & Notification
```

### 1.1 Tidak ada akun orang tua

Orang tua bukan actor login. Data orang tua berada di `student_guardians` sebagai informasi kontak. Akun siswa dapat dipakai dari beberapa device; setiap login membuat token/session terpisah dan tidak memerlukan metadata device.

### 1.2 Marketplace

Marketplace fase utama adalah marketplace internal PWA. Siswa dan pelatih dapat menjadi pembeli. Admin/petugas mengelola katalog, stok, order, dan pickup melalui web atau PWA sesuai permission.

Marketplace publik tidak aktif pada fase utama. Konsep future feature berada di `docs/MARKETPLACE_PUBLIC_PICKUP_BRIEF.md` dan akan menggunakan model booking pickup, bukan pengiriman.

## 2. Platform dan Akses

| Actor | Web/Filament | PWA/API |
|---|---:|---:|
| `admin` | Full | Tidak |
| `admin_staff` | Sesuai permission | Sesuai permission |
| `admin_finance` | Finance | Finance dan absensi personal |
| `admin_*` | Sesuai permission | Sesuai permission |
| `pelatih` | Opsional sesuai permission | Utama |
| `siswa` | Tidak | Utama |

Panel Web SSB tidak lagi hanya memeriksa role `admin`. Akses panel dan navigation ditentukan oleh role/permission. PWA menggunakan endpoint API yang sama dengan policy domain yang sesuai.

## 3. Starter Kit yang Tidak Menjadi Domain

Repo ini memiliki starter kit Shop, Blog, HR, dan Team. Kode tersebut boleh dipakai sebagai referensi UI Filament, tetapi tidak boleh dijadikan sumber skema SIMS.

Khusus starter Shop:

- Tabel produk dan order belum memiliki aturan tenant SSB.
- Status order masih berorientasi shipping.
- Terdapat alamat dan field delivery yang tidak dibutuhkan pickup.
- Customer terpisah dari user PWA.

Khusus starter HR:

- Struktur employee belum menggambarkan relasi personel-pelatih SSB.
- Tidak boleh dicampur dengan `employees` domain SSB tanpa keputusan migrasi.

Marketplace SSB harus memakai domain order/pickup yang memiliki buyer user, stok, pickup location, dan status pickup.

## 4. Pola API

API memakai lapisan berikut:

```text
Route
  -> Controller
  -> FormRequest
  -> Service
  -> Repository Interface
  -> Eloquent Repository
  -> Model
  -> API Resource
  -> ApiResponse
```

Aturan:

1. Controller hanya orkestrasi request dan response.
2. Controller tidak melakukan query Eloquent langsung.
3. Validasi request berada di FormRequest.
4. Logic bisnis berada di Service.
5. Service bergantung pada repository interface, bukan implementasi konkret.
6. Output memakai API Resource.
7. Response memakai envelope standar.
8. Semua endpoint terautentikasi otomatis ter-scope tenant.
9. Operasi pembayaran, stock reservation, pickup, promotion, dan attendance scan harus idempotent.

## 5. Domain Service yang Diprioritaskan

Service domain yang disarankan:

- `AuthService`
- `DeviceSessionService`
- `PlayerPromotionService`
- `SquadMembershipService`
- `TrainingScheduleService`
- `TrainingSessionService`
- `StudentAttendanceService`
- `EmployeeAttendanceService`
- `SimpleFaceVerificationService`
- `AssessmentService`
- `PlayerReportService`
- `TournamentRosterService`
- `PlayerRegistrationService`
- `FinanceBillService`
- `ScholarshipService`
- `MarketplaceOrderService`
- `StockReservationService`
- `PickupVerificationService`
- `InjuryReferralService`
- `AnnouncementService`
- `NotificationService`

Service yang mempunyai side effect harus dipakai bersama oleh API dan Filament. Contohnya pembuatan tagihan, publish pengumuman, pengiriman notifikasi, reservasi stok, dan verifikasi pickup.

## 6. Jadwal dan Sesi Latihan

Jadwal tidak disimpan sebagai record tanggal tunggal saja.

```text
training_schedule_templates
  -> training_sessions
       -> student_attendance_entries
```

Template menyimpan pola mingguan. Sesi menyimpan kejadian aktual pada tanggal tertentu. `schedule_exceptions` menangani pembatalan, perubahan jam, lokasi, pelatih, dan sesi tambahan.

Tidak ada Bell Schedule sekolah. Bila dibutuhkan, gunakan `training_slots` untuk slot waktu latihan yang dapat dipilih ulang.

## 7. Usia, Squad, dan Promosi

Aturan usia berada pada `age_groups`. Siswa ditempatkan ke `squads` melalui `student_squad_memberships` yang memiliki rentang waktu.

Promosi tahunan dilakukan melalui service:

1. Menghitung kandidat berdasarkan `birth_year`.
2. Membuat preview.
3. Meminta persetujuan admin.
4. Membuat membership baru.
5. Menyalin jadwal menjadi draft.
6. Membiarkan admin menyesuaikan pelatih dan jadwal.

Data historis tidak ditimpa.

## 8. Absensi

### 8.1 Pemain

Absensi pemain dilakukan pada sesi latihan dengan barcode/QR atau input manual pelatih. Server memvalidasi bahwa pemain memang menjadi anggota squad sesi tersebut.

### 8.2 Personel

Absensi personel memakai selfie, GPS, dan face matching sederhana. Server menghitung radius berdasarkan koordinat SSB, bukan mempercayai hasil perhitungan client.

MVP face verification hanya menyimpan:

- Foto referensi.
- Foto check-in/check-out.
- Skor matching.
- Status verified/rejected/manual.
- Waktu dan lokasi.

Tidak perlu liveness detection kompleks pada fase awal.

## 9. Finance dan Marketplace

### 9.1 Finance

Finance menggunakan snapshot nominal pada saat tagihan diterbitkan. Perubahan jenis tagihan atau beasiswa tidak boleh mengubah histori tagihan lama.

Pembayaran disimpan terpisah dari tagihan agar mendukung retry, callback, rekonsiliasi, partial payment, dan refund bila diperlukan.

### 9.2 Marketplace Pickup

PWA memakai service marketplace yang sama untuk siswa dan pelatih. Buyer harus login pada fase utama.

Flow:

```text
catalog -> cart -> checkout -> payment -> preparing
       -> ready_for_pickup -> pickup verification -> completed
```

Stok harus di-reserve saat checkout atau pembayaran sesuai kebijakan yang dipilih. Order yang kadaluarsa mengembalikan stok.

## 10. Filament

CRUD biasa memakai native Filament:

- Form.
- Table.
- Search.
- Filter.
- Sort.
- Relation manager.
- Widget dashboard.

Gunakan Service untuk:

- Generate/promote data massal.
- Pembuatan tagihan.
- Penerapan beasiswa.
- Recalculate raport.
- Publish dan dispatch notification.
- Reservasi stok.
- Verifikasi pickup.
- Proses rujukan cedera.

Repository API tidak dipaksa masuk ke `table()->query()` Filament.

## 11. Scheduled Job dan Event

Scheduled job yang dipersiapkan:

- Generate sesi latihan dari template.
- Generate tagihan recurring.
- Tandai tagihan overdue.
- Expire marketplace order dan release stock.
- Reminder jadwal.
- Reminder pembayaran.
- Notifikasi turnamen.
- Rekap dashboard.

Event yang perlu dipertimbangkan:

- `PlayerAccepted`
- `PlayerPromoted`
- `TrainingSessionCreated`
- `AttendanceRecorded`
- `TournamentRosterSelected`
- `BillIssued`
- `PaymentConfirmed`
- `MarketplaceOrderPaid`
- `PickupCompleted`
- `InjuryReported`

## 12. Keamanan dan Privasi

- Semua query domain memiliki tenant scope.
- Permission diperiksa pada level route, policy, service, dan query penting.
- Akun siswa hanya dapat melihat data miliknya.
- Akun siswa dapat login di beberapa device dengan token terpisah.
- File medis dan selfie tidak boleh public secara default.
- URL file sensitif menggunakan signed URL.
- Webhook pembayaran wajib memverifikasi signature.
- Order pickup hanya dapat diverifikasi oleh petugas berpermission.
- Face matching memiliki manual override dan audit.
- Data cedera memiliki akses terbatas.

## 13. Urutan Implementasi

1. Role, permission, tenant, user, device session.
2. Siswa, guardian information, employee, coach.
3. Age group, squad, membership, promotion.
4. Schedule template, session, calendar, attendance.
5. PPDB dan account provisioning.
6. Assessment, report, achievement, tournament.
7. Finance, scholarship, payment.
8. Marketplace PWA dan pickup.
9. Injury/referral dan announcement.
10. Hardening, testing, observability, dan UAT.

---

*Dokumen ini adalah acuan arsitektur awal dan harus diselaraskan lagi setelah ERD final disetujui.*
