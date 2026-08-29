# Project Rules Index

Before planning or editing, find the row whose globs match the file's path and read that rule file.

| Applies to | Rule file |
| --- | --- |
| app/Http/Controllers/Api/** | .ai/rules/api.md |
| app/Filament/App/** | .ai/rules/app.md |
| app/Providers/Filament/** | .ai/rules/filament.md |
| app/Services/{Squad*,PlayerPromotionService}.php, app/Models/{Squad,AgeGroup,TrainingPeriod,StudentSquadMembership,CoachSquadAssignment,SquadPromotionRun}.php | .ai/rules/squads.md |
| app/Services/{TrainingSession*,ScheduleTemplate*,ScheduleException*,CalendarEvent*,TrainingSchedule*}.php, app/Models/{TrainingScheduleTemplate,TrainingSession,CalendarEvent,ScheduleException}.php | .ai/rules/schedules.md |
| app/Services/StudentAttendanceService.php, app/Models/StudentAttendanceEntry.php, app/Http/Controllers/Api/V1/{StudentAttendance,CoachPlayerAttendance,AdminAttendance}Controller.php | .ai/rules/attendance.md |
| phpunit.xml | .ai/rules/general.md |
