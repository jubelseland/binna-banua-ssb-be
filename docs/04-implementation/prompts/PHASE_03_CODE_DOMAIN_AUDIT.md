# Prompt — Phase 3: Audit Code Existing terhadap Docs Baru

```text
Anda bekerja pada repository SIMS-SSB.

MODE: AUDIT ONLY.
JANGAN modify/delete/create file apa pun.

Docs final sudah lolos Phase 2 dan merupakan SOURCE OF TRUTH:
- docs/00-product/PRD_SIMS-SSB.md
- docs/00-product/ROLE_CHANNEL_MATRIX.md
- docs/01-architecture/architecture.md
- docs/01-architecture/ERD_SIMS-SSB.md
- docs/02-contract/API_CONTRACT_SIMS-SSB.md
- docs/02-contract/PWA_API_CONTRACT_BY_ROLE_AND_MENU.md
- docs/02-contract/WEB_MODULE_PERMISSION_MATRIX.md

CRITICAL:
CODE EXISTING BUKAN SOURCE OF TRUTH.
Jika code bertentangan dengan docs, docs menang.
Project belum production. Tidak perlu backward compatibility dan tidak perlu mempertahankan legacy schema demi history.

Tujuan fase ini:
Audit repository di level DOMAIN, bukan file detail dahulu, lalu klasifikasikan setiap domain existing sebagai:
- KEEP
- MODIFY
- DELETE
- REBUILD

Definisi:
KEEP = implementasi sudah sesuai docs final.
MODIFY = konsep masih digunakan, tetapi field/relation/behavior perlu berubah.
DELETE = domain tidak ada lagi pada docs final.
REBUILD = domain masih dibutuhkan tetapi implementation lama terlalu conflict untuk ditambal aman.

Audit minimal domain:
- platform/superadmin
- tenant/settings/home banner
- user/role/permission
- employee
- coach
- student/registration/guardian/documents
- age class
- squad/membership/coach assignment/progression
- training period/promotion
- schedule/session/calendar
- student attendance QR
- employee attendance
- coach attendance
- student leave
- employee leave
- report/achievement
- finance/billing/scholarship/payment
- tournament/team/roster/match
- injury/health partner/referral
- announcement/notification/push token
- marketplace

Cari juga starter-kit/legacy domain yang mungkin overlap: batches, old schedules, old attendances, parent-student, skill assessments, shop/customer/order, dll.

OUTPUT WAJIB:
1. Executive summary.
2. Domain matrix:
   Domain | Current implementation | Target docs | KEEP/MODIFY/DELETE/REBUILD | Reason | Dependencies.
3. Daftar table existing yang harus hilang/diganti.
4. Daftar table target yang belum ada.
5. Daftar behavior conflict paling berbahaya.
6. Dependency order untuk destructive realignment.
7. Blocker/unknown yang benar-benar harus dikonfirmasi sebelum Phase 4.

JANGAN menyusun sprint baru.
JANGAN memperbaiki code.
Stop setelah audit domain selesai.
```
