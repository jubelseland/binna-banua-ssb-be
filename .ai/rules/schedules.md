---
paths:
  - 'app/Services/TrainingSessionGenerator.php'
  - 'app/Services/ScheduleTemplateService.php'
  - 'app/Services/ScheduleExceptionService.php'
  - 'app/Services/CalendarEventService.php'
  - 'app/Services/TrainingScheduleQueryService.php'
  - 'app/Models/TrainingScheduleTemplate.php'
  - 'app/Models/TrainingSession.php'
  - 'app/Models/CalendarEvent.php'
  - 'app/Models/ScheduleException.php'
---

# Jadwal latihan (MOD-06)

## Dua dunia jadwal

Tabel `schedules` (FK `batches`/`coaches`) adalah modul lama. Jangan dihapus dan jangan dipakai untuk PWA baru. Domain SIMS memakai `training_schedule_templates` → `training_sessions`.

## Template menghasilkan sesi, exception tidak mengganti sesi

Sesi aktual adalah sumber kebenaran. Exception (`cancel`/`reschedule`/`relocate`/`substitute_coach`/`extra_session`) mengubah atau membuat baris `training_sessions`, lalu menyimpan jejak. Generate 14 hari, unique `(schedule_template_id, session_date)`, job harian idempotent.

## Libur memotong latihan

`calendar_events.affects_training` melewati generate dan membatalkan sesi `scheduled` di rentang tanggal. `squad_id` NULL = seluruh tenant.

## Konflik

Overlap jam di tanggal yang sama: 409 `SCHEDULE_SQUAD_OVERLAP` atau `SCHEDULE_COACH_OVERLAP`. Tidak ada overlap lokasi.

## Notifikasi

Hanya exception dan libur yang cancel sesi. Generate rutin tidak mengirim notifikasi. Tidak ada FCM.
