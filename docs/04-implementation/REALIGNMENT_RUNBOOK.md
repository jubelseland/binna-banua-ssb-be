# SIMS-SSB Realignment Runbook

Tujuan: memindahkan repository dari implementasi docs lama ke source of truth v3.0 tanpa mempertahankan compatibility layer yang tidak diperlukan.

## Gate 0 — Git Checkpoint

Sebelum mengganti docs/code:

```bash
git add .
git commit -m "chore: checkpoint before SIMS SSB v3 realignment"
git tag pre-sims-ssb-v3-realignment
```

## Phase 1 — Docs Baru

Replace docs lama dengan source-of-truth package ini. Hapus dokumen obsolete setelah checkpoint Git.

Jangan pertahankan `MARKETPLACE_PUBLIC_PICKUP_BRIEF.md` atau sprint lama sebagai current docs.

## Phase 2 — Docs Consistency Audit

Audit docs-only. Tidak menyentuh runtime code.

Gate: tidak ada konflik antar PRD/Architecture/ERD/API/PWA/Permission Matrix.

## Phase 3 — Code vs Docs Audit

Audit domain-level. Output KEEP/MODIFY/DELETE/REBUILD.

Gate: seluruh domain existing terklasifikasi.

## Phase 4 — File-Level Audit

Audit migrations/models/routes/controllers/services/requests/resources/policies/Filament/PWA/tests/seeders/factories.

Gate: ada file-by-file destructive plan.

## Phase 5 — Destructive Schema Realignment

Delete/replace obsolete migration and schema-related runtime code according to approved audit. Karena belum production, tidak perlu migration compatibility history.

Gate: tidak ada migration legacy yang sengaja dipertahankan hanya demi development history.

## Phase 6 — Rebuild Schema

Buat final migrations sesuai ERD v3.0 dan dependency order.

Verification Phase 6:

```bash
php artisan migrate:fresh
```

Phase 6 hanya membuktikan **schema structurally bootable** dari database kosong. Seeder baru diselaraskan pada Phase 8. Setelah Phase 8, gate yang benar adalah:

```bash
php artisan migrate:fresh --seed
```

Berhasilnya migration + seed masih belum berarti seluruh aplikasi aligned; Models, API, Web, PWA, dan integration tests baru final pada Phase 12.

Phase 6 **belum masuk sprint baru**. Ini masih realignment execution. Sprint baru dibuat pada Phase 13.

## Phase 7 — Models & Relations

Align Eloquent model/relationship/casts/scopes dengan ERD.

## Phase 8 — Seeder / Factory / Permission

Seed system roles, permission catalog, Admin full, Coach baseline, demo/reference data minimal. Factory mengikuti schema baru.

## Phase 9 — API Realignment

Align route/controller/action/request/resource/policy dengan API + PWA contract. Delete legacy endpoint yang tidak punya consumer final.

## Phase 10 — Web Dashboard

Align Filament/Web ke full Admin module, Coach baseline Web, Custom Role permission-based Web.

## Phase 11 — PWA

Align one PWA application ke Student/Coach/Employee contracts.

## Phase 12 — Integration Test

Jalankan lifecycle end-to-end, contract tests, tenant isolation, role/scope policy, dan removed-domain scan.

Gate: repository satu jalur dengan docs baru.

## Phase 13 — New Sprint

Baru setelah Phase 12, audit gap yang benar-benar tersisa dan generate sprint/backlog baru. Sprint lama tidak dibawa forward sebagai kewajiban kecuali task masih relevan terhadap source of truth v3.
