# SIMS-SSB — Full Realignment Prompts

Gunakan berurutan setelah Phase 1 docs replacement.

---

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

---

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

---

# Prompt — Phase 4: Audit Sampai Level File

```text
Anda bekerja pada repository SIMS-SSB.

MODE: AUDIT ONLY.
JANGAN modify/delete/create file apa pun.

Gunakan docs final dan hasil Phase 3 yang sudah disetujui.

Tujuan:
Turunkan audit domain Phase 3 menjadi inventory FILE-BY-FILE sehingga destructive cleanup Phase 5 tidak menebak-nebak.

Audit seluruh area:
- database/migrations
- database/seeders
- database/factories
- app/Models
- app/Http/Controllers
- app/Http/Requests
- app/Http/Resources
- app/Policies
- app/Services
- app/Actions
- app/Repositories jika ada
- app/Filament Resources/Pages/Widgets
- routes/api.php dan route lain
- middleware/auth/permission
- jobs/commands/listeners/events
- storage/file services
- PWA/frontend consumers bila repo yang sama
- tests Unit/Feature/Integration
- Bruno/API collection
- config terkait role/permission/notification/storage

Untuk SETIAP artefak relevan, klasifikasikan:
KEEP / MODIFY / DELETE / REBUILD.

Wajib trace dependency sebelum menyatakan DELETE:
- siapa import class ini?
- route mana memakai controller ini?
- model relation mana memakai table ini?
- seeder/factory/test mana memakai field lama?
- Filament resource mana memakai model lama?
- scheduled job/command mana memakai schema lama?

Wajib cari referensi string/table/field legacy secara repository-wide.

OUTPUT WAJIB:
1. Migration inventory:
   File | current table/change | action | replacement | dependency.
2. Model inventory.
3. Controller/Action/Service/Repository inventory.
4. Request/Resource/Policy inventory.
5. Route matrix:
   route | actor/consumer | action | final contract mapping.
6. Filament/Web inventory.
7. PWA/frontend consumer mapping.
8. Seeder/factory inventory.
9. Test inventory.
10. Bruno/API collection inventory.
11. Jobs/commands/events/listeners inventory.
12. Ordered DELETE list.
13. Ordered MODIFY/REBUILD list.
14. Files yang benar-benar KEEP tanpa perubahan.
15. Risks jika deletion dilakukan dalam urutan salah.

Simpan format laporan agar dapat langsung dipakai sebagai execution checklist Phase 5.
JANGAN melakukan perubahan code pada fase ini.
```

---

# Prompt — Phase 5: Destructive Schema Realignment

```text
Anda bekerja pada repository SIMS-SSB.

MODE: EXECUTION.
Project masih DEVELOPMENT dan BELUM PRODUCTION.
Git checkpoint pre-realignment sudah tersedia.
Gunakan hasil Phase 4 yang sudah disetujui sebagai execution checklist.

SOURCE OF TRUTH:
- docs final v3.0
- approved Phase 3–4 audit

CRITICAL RULES:
1. Tidak perlu backward compatibility.
2. Tidak perlu mempertahankan migration lama demi history development.
3. Git history adalah archive versi lama.
4. Jangan membuat compatibility table/adapter/view untuk domain yang sudah dihapus.
5. Jangan membuat migration rename/drop berlapis hanya untuk mempertahankan schema lama jika final migration dapat ditulis bersih.
6. Jangan implement fitur baru di luar docs.

Tujuan Phase 5:
Membersihkan repository dari schema/domain legacy sehingga Phase 6 dapat membangun final database dari nol tanpa dua jalur schema.

Lakukan berdasarkan approved file audit:
- delete migration obsolete;
- delete migration patch/bridge yang hanya mendukung desain lama;
- delete model/domain runtime yang benar-benar sudah dibatalkan bila aman menurut dependency audit;
- delete seed/factory/test yang hanya menguji legacy domain;
- delete route/controller/service/request/resource/policy yang khusus domain yang sudah DELETE, bila tidak diperlukan oleh target;
- remove references/imports/config terhadap deleted artifacts;
- jangan membangun final migration lengkap pada fase ini kecuali perubahan minimal diperlukan agar repository tidak memiliki duplicate schema source.

Explicitly remove target legacy bila ada:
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
platform role/permission subsystem yang tidak dipakai
face matching schema
fixed admin_* role seed assumptions

JANGAN menghapus reusable infrastructure hanya karena namanya lama bila Phase 4 menetapkannya MODIFY/KEEP.

OUTPUT AKHIR:
1. Daftar file deleted.
2. Daftar file modified untuk menghapus dependency legacy.
3. Remaining legacy search results (harus 0 sebagai current runtime; docs deprecated text boleh diabaikan).
4. Known temporary broken areas yang memang menunggu Phase 6/7.
5. Konfirmasi bahwa hanya satu target schema direction yang tersisa.

Jangan membuat sprint.
```

---

# Prompt — Phase 6: Rebuild Schema dari Nol

```text
Anda bekerja pada repository SIMS-SSB setelah Phase 5 destructive cleanup.

MODE: EXECUTION — DATABASE SCHEMA ONLY.

SOURCE OF TRUTH UTAMA:
- docs/01-architecture/ERD_SIMS-SSB.md
- docs/01-architecture/architecture.md
- docs/00-product/PRD_SIMS-SSB.md

Tujuan:
Bangun migration FINAL dari nol sesuai ERD v3.0. Jangan membawa struktur legacy kembali.

Project belum production, maka migration folder boleh merepresentasikan final schema secara bersih.

Ikuti dependency order ERD.
Pastikan:
- PK/FK sesuai docs;
- nullable sesuai docs;
- unique constraint sesuai docs;
- PostgreSQL partial unique index untuk one-active membership/head coach/active period bila diperlukan;
- CHECK constraint untuk schedule owner XOR squad/tournament_team;
- indexes untuk FK dan query kritikal;
- no duplicate field sebagai source of truth;
- permissions global tidak punya tenant_id;
- roles tenant-scoped;
- platform_users terpisah;
- same-tenant invariant didukung schema sejauh mungkin dan sisanya akan dijaga service/policy;
- no face matching fields;
- no legacy tables.

Wajib cek target tables terhadap ERD satu per satu.

Setelah migration selesai:
1. jalankan static review migration order/FK;
2. jalankan:
   php artisan migrate:fresh
3. perbaiki migration sampai command tersebut sukses dari database kosong.

CATATAN PENTING:
JANGAN menganggap `php artisan db:seed` sebagai gate Phase 6 karena Seeder/Factory/Permission baru diselaraskan pada Phase 8.
Jika DatabaseSeeder existing otomatis berjalan dan conflict, jangan memaksa mempertahankannya; catat untuk Phase 8 atau lakukan penyesuaian minimal hanya agar tidak menghalangi migration.

OUTPUT:
- migration files created/changed;
- table count final;
- constraints/indexes penting;
- hasil `php artisan migrate:fresh`;
- legacy table scan;
- blocker yang menunggu Phase 7/8.

Jangan implement controller/API/Web/PWA.
```

---

# Prompt — Phase 7: Models & Relations

```text
Anda bekerja pada repository SIMS-SSB setelah final migrations Phase 6 berhasil `php artisan migrate:fresh`.

MODE: EXECUTION — ELOQUENT DOMAIN MODEL ONLY.

SOURCE OF TRUTH:
- docs/01-architecture/ERD_SIMS-SSB.md
- docs/01-architecture/architecture.md
- docs/00-product/PRD_SIMS-SSB.md

Tujuan:
Selaraskan seluruh Eloquent model, relation, casts, scopes, enums/constants, dan domain ownership dengan schema final v3.0.

Aturan:
1. Jangan menghidupkan relation/table legacy.
2. Jangan menambah field yang tidak ada di ERD hanya agar code lama tetap hidup.
3. Hapus model/relation legacy yang masih tersisa.
4. Model relation harus mencerminkan FK final.
5. Same-tenant scope harus mudah ditegakkan oleh policy/service.
6. Jangan implement controller/API/UI pada fase ini.

Wajib audit dan align minimal:
- Tenant, settings, banner;
- User, Role, Permission pivots;
- Employee, CoachProfile;
- Student, Guardian, Document;
- AgeClass, Squad, StudentSquadMembership, CoachSquadAssignment, SquadProgressionRule;
- TrainingPeriod, PromotionRun;
- Tournament, TournamentTeam, TournamentRoster, TournamentMatch;
- TrainingScheduleTemplate, TrainingSession, CalendarEvent;
- StudentAttendanceEntry, EmployeeAttendanceEntry, CoachAttendanceEntry;
- StudentLeaveRequest, EmployeeLeaveRequest;
- PlayerReport, AchievementType, PlayerAchievement;
- Injury, HealthPartner, InjuryReferral;
- BillType, BillingRule, StudentFeeOverride, FinanceBill, Scholarship, ScholarshipBillType, StudentScholarship, FinancePaymentAttempt, FinancePayment;
- Announcement, AnnouncementTarget, Notification, UserPushToken;
- MarketplaceCategory, MarketplaceProduct, MarketplaceOrder, MarketplaceOrderItem;
- PlatformUser.

Wajib hapus relation lama seperti:
- Student -> playerRegistration
- Student -> ageGroup
- Student -> squad langsung
- Squad -> trainingPeriod langsung
- schedule exception relation
- assessment relations
- marketplace payment/pickup/variant relations

Business-relevant model helpers/scopes yang boleh dibuat:
- Student active membership;
- Coach active squad assignments;
- current active training period;
- active products/banners;
- own tenant scope helpers.

Jangan menyimpan calculated age sebagai persistent field. Age Class dihitung dari birth_date + reference_year dan rule AgeClass.

OUTPUT:
1. Models changed/created/deleted.
2. Relation map final.
3. Cast/status handling final.
4. Legacy relation search result.
5. Tests/model smoke check yang dijalankan.

Stop sebelum Seeder/API/Web/PWA.
```

---

# Prompt — Phase 8: Seeder, Factory, Role & Permission

```text
Anda bekerja pada repository SIMS-SSB setelah migrations dan models sudah aligned.

MODE: EXECUTION — SEEDER/FACTORY/RBAC FOUNDATION.

SOURCE OF TRUTH:
- docs/00-product/ROLE_CHANNEL_MATRIX.md
- docs/02-contract/WEB_MODULE_PERMISSION_MATRIX.md
- docs/01-architecture/ERD_SIMS-SSB.md

Tujuan:
Membangun seeder/factory final agar database fresh dapat langsung memiliki foundation role/permission/demo data yang valid terhadap schema v3.0.

Aturan utama:
- System roles hanya: admin, pelatih, siswa.
- System roles tidak dapat dihapus.
- Permission adalah global system-defined catalog.
- Admin role per tenant mendapatkan SEMUA tenant permissions.
- Pelatih mendapatkan Coach baseline Web permissions sesuai WEB_MODULE_PERMISSION_MATRIX.md.
- Siswa tidak mendapatkan Web Dashboard permissions.
- Custom Role tidak perlu diseed sebagai fixed role; bila demo perlu, gunakan satu contoh custom employee role saja.
- Custom Role user wajib punya Employee record.
- Coach user wajib User -> Employee -> CoachProfile + role pelatih.
- Student user wajib link ke Student + role siswa.
- Tidak ada fixed admin_staff/admin_finance/admin_operations/admin_health/admin_tournament system roles.

Update/create:
- PermissionSeeder/global catalog;
- Role seeding per tenant;
- role_permissions baseline;
- factories sesuai schema final;
- DatabaseSeeder dependency order;
- sample tenant/admin/coach/student/employee minimal bila diperlukan untuk test/dev;
- minimal AgeClass/Squad/Period data hanya bila memang dibutuhkan demo/test dan tidak hardcode business client permanen.

Wajib hapus/ubah seeder legacy yang membuat:
- age_groups;
- PPDB tables;
- assessment templates;
- fixed admin_* roles;
- squad capacity/training_period FK lama;
- marketplace variant/location/payment data;
- face matching config.

Setelah selesai jalankan dari kosong:

php artisan migrate:fresh --seed

atau:
php artisan migrate:fresh
php artisan db:seed

Gate Phase 8:
KEDUA migration dan seeding harus sukses dari database kosong.

Tambahkan tests minimal:
- system roles ada dan protected flag benar;
- Admin mendapat semua permissions;
- Coach baseline permission sesuai matrix;
- satu user dapat multiple roles;
- demo Coach memiliki Employee + CoachProfile;
- demo Custom Role user memiliki Employee;
- no legacy role seed.

OUTPUT:
1. Seeder/factory files changed.
2. Permission count dan grouped modules.
3. Admin/Coach baseline summary.
4. Hasil `migrate:fresh --seed`.
5. Test results.

Jangan implement API/Web/PWA pada fase ini.
```

---

# Prompt — Phase 9: API Realignment

```text
Anda bekerja pada repository SIMS-SSB setelah schema, models, seeder, factory, role, permission sudah aligned.

MODE: EXECUTION — API/DOMAIN APPLICATION LAYER.

SOURCE OF TRUTH:
- docs/02-contract/API_CONTRACT_SIMS-SSB.md
- docs/02-contract/PWA_API_CONTRACT_BY_ROLE_AND_MENU.md
- docs/02-contract/WEB_MODULE_PERMISSION_MATRIX.md
- docs/01-architecture/ERD_SIMS-SSB.md
- docs/00-product/PRD_SIMS-SSB.md

Tujuan:
Selaraskan routes, controllers/actions/services, Form Requests, Resources, Policies, Jobs/Commands/Listeners, dan Bruno API collection dengan contract v3.0.

CRITICAL:
- Delete/rebuild endpoint legacy yang tidak ada di final contract.
- Jangan mempertahankan `/player-registrations`, assessment scoring, age-groups, schedule-exceptions, marketplace payment/pickup/public endpoints, parent login, atau face matching.
- Actor ownership dan tenant isolation wajib server-side.
- PWA path final mengikuti PWA contract.

Implement/align vertical slices:
1. Auth + actor resolution.
2. Student profile/home/session/attendance/leave/report/achievement/tournament/health/bills/marketplace/notification.
3. Coach profile/session attendance/check-in/QR/team/leave/tournament/marketplace/notification.
4. Employee profile/daily attendance/notification.
5. Shared bilingual output.
6. Student registration via `students`, bukan PPDB table.
7. Finance pricing/bill/payment actions.
8. Promotion preview/execute.
9. Marketplace simple order/cancel.

QR contract:
- Coach/Admin opens attendance.
- Signed QR 60-second rotating token, stateless.
- Student scans token.
- No QR table.

Student leave:
- Coach approve -> auto_approve_at +10m.
- Admin review Web action can approve/reject.
- Scheduled job auto-approves eligible `coach_approved` rows.

Marketplace:
- create order + decrement stock in one transaction/lock;
- buyer cancel own pending + restore stock;
- no marketplace payment API;
- no admin cancel action.

Finance:
- payment attempt + confirmed payment separate;
- idempotency/callback rules;
- bill snapshot immutable from current pricing rules.

Wajib policy tests:
- cross-tenant forbidden;
- Student cannot access another Student;
- Coach scope Team/Session;
- Employee own attendance;
- Marketplace own order;
- Admin Web action permission as applicable.

Update Bruno:
- only final PWA/shared endpoints;
- remove legacy requests;
- organize by Student/Coach/Employee/shared.

OUTPUT:
1. Route matrix final.
2. Files changed/deleted.
3. Legacy endpoints removed.
4. Contract coverage table endpoint -> test -> Bruno.
5. Test results.
6. Remaining gap for Web/PWA UI only.

Jangan membuat sprint baru.
```

---

# Prompt — Phase 10: Web Dashboard Realignment

```text
Anda bekerja pada repository SIMS-SSB setelah API/domain layer aligned.

MODE: EXECUTION — WEB/FILAMENT.

SOURCE OF TRUTH:
- docs/02-contract/WEB_MODULE_PERMISSION_MATRIX.md
- docs/00-product/ROLE_CHANNEL_MATRIX.md
- docs/00-product/PRD_SIMS-SSB.md
- docs/01-architecture/ERD_SIMS-SSB.md

Tujuan:
Jadikan Web Dashboard satu implementasi final di mana:
- Admin memiliki SEMUA tenant modules/actions;
- Coach memiliki baseline Coach Web modules + permission tambahan;
- Custom Role memiliki menu/action sesuai permission;
- Custom Role selalu Employee;
- sidebar/action tidak hardcoded berdasarkan fixed admin_* names.

Wajib audit/implement semua module Admin:
Dashboard;
Profil SSB;
User & Access;
Employee;
Coach;
Student/Registration/Guardian/Documents;
Age Class;
Squad/Membership/Coach Assignment/Progression;
Training Period;
Promotion;
Schedule;
Training Session;
Student Attendance;
Employee Attendance;
Coach Attendance;
Student Leave;
Employee Leave;
Calendar;
Raport;
Prestasi;
Tournament/Team/Roster/Match;
Injury/Referral/Health Partner;
Bill Type/Billing Rule/Fee Override/Finance Bill;
Scholarship;
Finance Payment;
Marketplace Category/Product/Order;
Announcement;
Home Banner;
Notification view.

Nested resources jangan dipaksa menjadi sidebar terpisah bila contract menyatakan child/detail:
- Guardian/Documents di Student;
- Membership/Coach Assignment di Team;
- Tournament Roster di Tournament Team;
- Referral di Injury;
- Scholarship assignment di Student/Scholarship;
- Announcement target di Announcement.

Business invariants:
- Admin punya Session attendance open/manual/override/close/complete.
- Admin tidak boleh cancel Marketplace order.
- Marketplace complete modal wajib payment_method cash/transfer/qris + sale_note.
- Student Registration tidak memakai PlayerRegistration Resource.
- Raport hanya average_score + file.
- No Assessment UI.
- No face matching UI.

Navigation/authorization:
- Admin sees all.
- Coach baseline visible according seeded permission + policy scope.
- Custom Role only permission modules.
- Do not use if role === admin_finance/admin_health/etc.

Coach scope:
- Student/Team/Session only relevant assignment.
- Coach Web baseline actions from matrix.

Wajib tests/smoke:
- Admin can access all registered resources/pages.
- Coach sees baseline but cannot access admin-only mutation.
- Custom Role menu changes with permissions.
- cross-tenant resource access forbidden.
- system roles protected.

OUTPUT:
1. Final sidebar map.
2. Filament Resources/Pages changed/deleted.
3. Permission mapping per resource/action.
4. Coach scope policy summary.
5. Removed legacy resources.
6. Test/smoke results.

Jangan membuat sprint baru.
```

---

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

---

# Prompt — Phase 12: Integration & Contract Validation

```text
Anda bekerja pada repository SIMS-SSB setelah Phase 1–11 selesai.

MODE: VALIDATION / FIX ONLY FOR CONTRACT VIOLATIONS.
Jangan menambah fitur baru.

SOURCE OF TRUTH:
seluruh docs v3.0.

Tujuan:
Buktikan repository sekarang satu jalur dengan docs final dan tidak lagi bergantung pada desain lama.

1. Fresh boot test:
php artisan migrate:fresh --seed

Harus sukses dari database kosong.

2. Automated tests:
- run full relevant test suite;
- type/static analysis bila project menyediakan;
- route list audit;
- permission/policy tests.

3. End-to-end core lifecycle WAJIB:
Tenant/Admin
→ create Employee
→ create Coach
→ Student registration langsung ke students
→ Admin accept + create/link Student user
→ Age Class
→ Squad
→ Student membership
→ Coach assignment
→ Training Period
→ Schedule
→ Session
→ Coach Session check-in GPS+selfie
→ open attendance
→ Student scan 60s QR
→ attendance recorded
→ close/complete Session

4. Student Leave E2E:
Student submit
→ Coach approve
→ Admin approve/reject
DAN test auto-approve setelah 10 menit bila Admin tidak bertindak.

5. Promotion E2E:
reference year change
→ preview
→ progression
→ optional override
→ execute once/idempotent
→ old membership ended + new active membership.

6. Raport:
Admin upload average+file
→ Student sees average + downloads own file.

7. Finance:
pricing priority
→ scholarship
→ bill snapshot
→ payment attempt
→ confirmed/partial payment
→ bill status.

8. Tournament:
create tournament
→ create team
→ assign student directly
→ tournament training schedule uses SAME schedule/session engine
→ match result.

9. Health:
injury
→ health partner
→ referral
→ Student read-only own injury.

10. Marketplace:
product stock
→ Student/Coach order
→ stock decrement
→ order_number
→ buyer cancel pending restores stock
→ separate order complete flow by Admin with cash/transfer/qris
→ assert Admin cannot cancel.

11. Communication:
announcement bilingual target
→ resolve users
→ notification bilingual
→ own notification/push token.

12. Security:
- cross-tenant UUID denied;
- Student cross-account denied;
- Coach outside Team denied;
- Custom Role permission denied/allowed correctly;
- system roles protected;
- Admin full tenant modules.

13. Legacy scan must produce ZERO runtime references to removed current domains:
player_registrations
age_groups
schedule_exceptions
assessment*
tournament result/period/schedule subsystem
partner_hospitals/clinics
marketplace variants/location/payment/pickup
face matching
fixed admin_* role behavior

OUTPUT WAJIB:
- PASS/FAIL per scenario;
- exact failed test/route/file;
- fixes performed only for contract violations;
- final docs-vs-code coverage matrix;
- list remaining product gaps (if any) without inventing sprint yet;
- final verdict: ALIGNED / NOT ALIGNED.

Phase 13 hanya boleh dimulai bila verdict ALIGNED atau remaining gaps sudah jelas dan tidak berasal dari legacy conflict.
```

---

# Prompt — Phase 13: Buat Sprint Baru

```text
Anda bekerja pada SIMS-SSB setelah Phase 12 integration/contract validation selesai.

MODE: PLANNING ONLY.
JANGAN coding pada fase ini.

SOURCE OF TRUTH:
- seluruh docs v3.0;
- hasil final Phase 12;
- current code yang sudah ALIGNED.

CRITICAL:
Sprint/task lama bukan kewajiban dan tidak boleh dibawa otomatis.
Buat backlog HANYA dari gap yang masih tersisa terhadap docs v3.0 atau pekerjaan production-hardening yang benar-benar dibutuhkan.

Tujuan:
Membuat `docs/04-implementation/SPRINT_BE_API_REFACTOR.md` baru (nama boleh dinormalisasi menjadi `SPRINT_IMPLEMENTATION.md`) yang menjadi timeline pekerjaan setelah realignment.

Langkah:
1. Baca hasil Phase 12.
2. Inventaris gap tersisa per domain.
3. Hapus gap palsu yang berasal dari requirement lama.
4. Kelompokkan task berdasarkan dependency, bukan urutan sidebar.
5. Pisahkan Backend/API, Web Dashboard, PWA bila consumer berbeda.
6. Setiap task wajib punya:
   - ID;
   - objective;
   - source contract/doc section;
   - dependencies;
   - scope exact;
   - acceptance criteria;
   - test requirement;
   - files/domain likely touched (tanpa mengunci implementasi terlalu dini).
7. Jangan membuat placeholder fitur yang tidak ada di docs.
8. Jangan membuat task compatibility legacy.

Urutan dependency recommended:
Foundation/remaining hardening
→ Student/Personnel core gaps
→ Team/Training gaps
→ Attendance/Leave gaps
→ Report/Finance gaps
→ Tournament/Health gaps
→ Communication
→ Marketplace
→ Web/PWA polish
→ final QA/production readiness.

OUTPUT:
1. Summary gap.
2. New sprint waves/batches.
3. Task list dengan dependency.
4. Critical path.
5. Parallelizable tasks untuk Programmer A/B bila relevan.
6. Definition of Done global.
7. Explicit list old sprint items yang TIDAK dibawa karena obsolete.

JANGAN modify runtime code.
```
