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
