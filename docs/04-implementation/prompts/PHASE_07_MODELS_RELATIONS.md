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
