# SIMS-SSB — Source of Truth v3.0

Status: **FINAL BASELINE HASIL AUDIT 0–37**  
Target: Development / pre-production  
Database: PostgreSQL  
Backend: Laravel  
Web Dashboard: Filament/Web  
PWA: satu aplikasi PWA untuk Student, Coach, dan Pegawai/Custom Role

## Aturan Utama

Dokumen pada paket ini adalah source of truth baru. Code existing bukan source of truth bila bertentangan dengan dokumen ini.

Urutan prioritas bila terjadi konflik:

1. `00-product/PRD_SIMS-SSB.md`
2. `00-product/ROLE_CHANNEL_MATRIX.md`
3. `01-architecture/architecture.md`
4. `01-architecture/ERD_SIMS-SSB.md`
5. `02-contract/API_CONTRACT_SIMS-SSB.md`
6. `02-contract/PWA_API_CONTRACT_BY_ROLE_AND_MENU.md`
7. `02-contract/WEB_MODULE_PERMISSION_MATRIX.md`

Dokumen audit/implementation tidak boleh mengubah keputusan produk, arsitektur, ERD, atau contract secara diam-diam.

## Keputusan Refactor

Project masih development dan belum production. Karena itu realignment bersifat schema-first dan destructive refactor diperbolehkan:

- migration lama boleh dihapus/diganti;
- tabel legacy tidak perlu dipertahankan;
- model/controller/service/request/resource/policy/test lama boleh dihapus bila tidak lagi sesuai;
- tidak perlu backward compatibility untuk domain yang telah dibatalkan;
- tidak perlu compatibility layer atau adapter untuk desain lama;
- database boleh dibangun ulang dengan `php artisan migrate:fresh` dan `php artisan db:seed`.

Git history menjadi tempat menyimpan versi lama.

## Dokumen yang Sengaja Tidak Ada Lagi

Dokumen seperti `MARKETPLACE_PUBLIC_PICKUP_BRIEF.md` dan sprint refactor lama tidak menjadi source of truth baru. Marketplace final adalah marketplace internal sederhana, tanpa online payment, pickup subsystem, shipping, public guest order, atau stock-location subsystem.

Sprint baru **belum boleh dibuat** sebelum Phase 12 selesai. Phase 13 menghasilkan sprint baru dari gap tersisa setelah code sudah aligned terhadap contract baru.

## Urutan Realignment

1. Phase 1 — Replace docs dengan paket ini.
2. Phase 2 — Audit konsistensi antar-docs.
3. Phase 3 — Audit code existing terhadap docs baru.
4. Phase 4 — Audit sampai level file.
5. Phase 5 — Destructive schema realignment.
6. Phase 6 — Rebuild schema dari nol.
7. Phase 7 — Models dan relations.
8. Phase 8 — Seeder, factory, role, permission.
9. Phase 9 — API realignment.
10. Phase 10 — Web Dashboard realignment.
11. Phase 11 — PWA realignment.
12. Phase 12 — Integration/contract test.
13. Phase 13 — Buat sprint baru dari gap yang tersisa.

Prompt siap pakai tersedia di `04-implementation/prompts/`.
