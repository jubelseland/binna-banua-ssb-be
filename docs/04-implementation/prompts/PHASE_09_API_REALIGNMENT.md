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
