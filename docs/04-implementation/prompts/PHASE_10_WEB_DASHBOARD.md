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
