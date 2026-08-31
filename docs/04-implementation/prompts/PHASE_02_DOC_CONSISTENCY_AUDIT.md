# Prompt — Phase 2: Audit Konsistensi Docs Baru

```text
Anda bekerja pada repository SIMS-SSB.

MODE: AUDIT ONLY.
JANGAN mengubah code, migration, route, test, atau file dokumentasi apa pun pada fase ini.

SOURCE OF TRUTH WAJIB DIBACA:
- docs/00-product/PRD_SIMS-SSB.md
- docs/00-product/ROLE_CHANNEL_MATRIX.md
- docs/01-architecture/architecture.md
- docs/01-architecture/ERD_SIMS-SSB.md
- docs/02-contract/API_CONTRACT_SIMS-SSB.md
- docs/02-contract/PWA_API_CONTRACT_BY_ROLE_AND_MENU.md
- docs/02-contract/WEB_MODULE_PERMISSION_MATRIX.md

Tujuan:
Audit apakah semua docs final tersebut benar-benar satu arah dan tidak saling conflict sebelum repository disentuh.

Prinsip:
1. PRD adalah business source of truth tertinggi.
2. Architecture dan ERD harus mengikuti PRD.
3. API/PWA/Web Permission contract harus mengikuti Architecture + ERD.
4. Jangan mempertahankan konsep lama hanya karena pernah diimplementasikan.
5. Jangan membuat rekomendasi backward compatibility; project belum production.

Wajib cek minimal:
- actor final: Superadmin, Admin, Coach, Custom Role/Employee, Student, Guardian;
- system roles hanya admin/pelatih/siswa;
- multiple roles;
- Custom Role selalu Employee;
- Admin Web full semua module;
- Coach PWA fixed dan Coach Web baseline + permission tambahan;
- Employee PWA fixed;
- Student PWA fixed;
- player_registrations sudah tidak ada;
- age_groups sudah menjadi age_classes;
- squad tidak punya training_period_id/capacity;
- promotion menggunakan progression + membership;
- one schedule engine untuk Squad/Tournament Team;
- tidak ada schedule_exceptions;
- Student scan QR Coach, QR berubah 60 detik, stateless;
- Employee daily attendance berbeda dengan Coach session attendance;
- tidak ada face matching;
- student leave Coach → Admin → auto approve 10 menit;
- tidak ada assessment/score engine;
- Raport hanya average_score + uploaded file;
- Tournament tanpa confirmation Student;
- health_partners mengganti hospital/clinic table terpisah;
- Announcement/Notification bilingual;
- Marketplace final hanya category/product/order/order_item, no payment/pickup/variant/public;
- Marketplace Admin tidak bisa cancel, buyer yang cancel pending order;
- platform_users saja untuk platform fase awal.

Lakukan pencarian seluruh docs untuk istilah legacy:
player_registrations
registration_documents
age_groups
schedule_exceptions
assessment_templates
assessment_criteria
player_assessments
player_assessment_scores
tournament_periods
tournament_results
tournament_schedules
tournament_training_sessions
partner_hospitals
partner_clinics
marketplace_variants
pickup_locations
location_stocks
stock_movements
marketplace_payments
pickup_confirmations
face_matching
admin_staff
admin_finance
admin_operations
admin_health
admin_tournament

Kemunculan istilah legacy boleh ada HANYA pada bagian explicitly removed/deprecated. Jika masih dinyatakan current design, tandai sebagai conflict.

OUTPUT WAJIB:
1. Verdict: CONSISTENT atau NOT CONSISTENT.
2. Tabel conflict:
   - file
   - section
   - statement A
   - conflicting statement B
   - recommended canonical decision berdasarkan PRD/audit final.
3. Daftar istilah legacy yang masih muncul sebagai current design.
4. Daftar ambiguity yang dapat membuat agent implementasi berbeda.
5. Daftar exact edits yang dibutuhkan untuk membuat docs 100% consistent.

JANGAN melakukan edit. Stop setelah laporan audit.
Jika tidak ada conflict, katakan eksplisit bahwa docs siap menjadi source of truth untuk Phase 3.
```
