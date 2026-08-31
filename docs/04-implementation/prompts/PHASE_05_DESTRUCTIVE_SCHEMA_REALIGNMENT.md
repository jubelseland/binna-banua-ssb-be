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
