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
