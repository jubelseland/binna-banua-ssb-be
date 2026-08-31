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
