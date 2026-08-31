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
