# Prompt — Phase 11: PWA Realignment

```text
Anda bekerja pada SIMS-SSB setelah backend/API dan Web Dashboard aligned.

MODE: EXECUTION — ONE PWA APPLICATION.

SOURCE OF TRUTH:
- docs/02-contract/PWA_API_CONTRACT_BY_ROLE_AND_MENU.md
- docs/00-product/ROLE_CHANNEL_MATRIX.md
- docs/02-contract/API_CONTRACT_SIMS-SSB.md

Tujuan:
Pastikan hanya ada satu PWA app dengan actor-specific navigation:
- Student PWA fixed;
- Coach PWA fixed;
- Employee/Custom Role PWA fixed;
- Admin/Superadmin/Guardian tidak memiliki PWA flow.

STUDENT MENU WAJIB:
Home
Jadwal
Absensi
Izin
Raport
Prestasi
Turnamen
Kesehatan
Tagihan
Marketplace
Notifikasi
Profil

COACH MENU WAJIB:
Home
Jadwal Saya
Session / Absensi Pemain
Absensi Saya
Team Saya
Izin Pemain
Turnamen
Marketplace
Notifikasi
Profil

EMPLOYEE/CUSTOM ROLE MENU WAJIB:
Home
Absensi Saya
Notifikasi
Profil

Aturan:
- Custom Role tidak otomatis mendapat CRUD Web di PWA.
- Coach core PWA tidak bergantung Web permission checklist.
- Student own data menggunakan auth context, bukan arbitrary student_id.
- Marketplace Cart client-side/local state; no cart API/table.
- Marketplace order shows order_number and SSB profile address.
- Buyer can cancel own pending order.
- No online Marketplace payment UI.
- Coach Student Attendance QR is displayed by Coach, scanned by Student.
- QR refresh every 60 seconds.
- Employee attendance = daily weekday GPS+selfie.
- Coach attendance = Session check-in GPS+selfie.
- Raport only average score + file download.
- Tournament assignment has no accept/reject UI.
- Injury Student is read-only.
- Announcement/Notification/Marketplace bilingual UI chooses locale from API bilingual payload.

Remove obsolete screens/flows:
- assessment/skill input;
- PPDB separate user flow inside authenticated app;
- Coach scans Student QR;
- face matching;
- marketplace pickup code/online payment/variant/location selection;
- tournament call-up confirmation;
- fixed admin_* PWA variants.

Wajib test/smoke actor navigation dan API binding.

OUTPUT:
1. Route/menu map per actor.
2. API binding map screen -> endpoint.
3. Removed legacy screens/components/state.
4. Actor access test results.
5. Remaining UX-only gap if any.

Jangan membuat sprint baru.
```
