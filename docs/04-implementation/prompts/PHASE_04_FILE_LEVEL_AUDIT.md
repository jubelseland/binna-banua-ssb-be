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
