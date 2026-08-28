---
paths:
  - 'app/Services/SquadMembershipService.php'
  - 'app/Services/PlayerPromotionService.php'
  - 'app/Services/SquadService.php'
  - 'app/Models/Squad.php'
  - 'app/Models/AgeGroup.php'
  - 'app/Models/TrainingPeriod.php'
  - 'app/Models/StudentSquadMembership.php'
  - 'app/Models/CoachSquadAssignment.php'
  - 'app/Models/SquadPromotionRun.php'
---

# Squad, Membership, dan Promosi (MOD-04)

## Membership adalah histori, bukan kolom posisi

Perpindahan squad tidak pernah mengubah `squad_id` membership yang ada. Tutup membership lama dengan `ends_at` dan status `transferred`, lalu buat baris baru. Jangan menambahkan kolom "squad aktif" di `students`; squad aktif dibaca dari `student_squad_memberships` yang `status = active` dan `ends_at IS NULL`.

## Promosi wajib idempotent

`POST /admin/promotions` menerima `idempotency_key` dan `PlayerPromotionService::promote()` mengembalikan `SquadPromotionRun` yang sudah ada bila key-nya berulang. Tabel `squad_promotion_runs` hanya penyimpan guard itu, bukan entitas domain, dan tidak ada di ERD §4 asli. Jangan menaruh logika bisnis lain di sana.

`preview()` harus tetap dry run murni. Kalau menambah aturan promosi, tambahkan di `resolveCandidate()` supaya preview dan eksekusi tidak pernah berbeda.

## Aturan kelompok usia pakai birth_year

Pencocokan kelompok usia memakai `students.birth_year`, bukan `birthdate`. Siswa tanpa `birth_year` di-skip dengan alasan eksplisit, bukan error.

## batches lama masih hidup

Tabel `batches` belum dihapus dan masih dipakai Filament, `students.batch_id`, serta `schedules`. Sampai modul jadwal pindah ke `squads`, kedua konsep hidup berdampingan. Jangan menghapus atau memigrasikan `batches` di modul squad.

## Kapasitas dan pelatih utama

Kapasitas squad dijaga di service, bukan di database. Satu squad hanya boleh punya satu `coach_squad_assignments` bertipe `head` yang aktif (`ends_at IS NULL`).
