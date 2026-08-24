<?php

namespace App\Repositories\Eloquent;

use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

class EloquentAttendanceRepository implements AttendanceRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Attendance>
     */
    public function paginateForSchedule(Schedule $schedule, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        [$column, $direction] = $this->parseSort($sort);

        return Attendance::query()
            ->where('schedule_id', $schedule->getKey())
            ->with(['student:id,batch_id,name', 'recorder:id,name'])
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Attendance>
     */
    public function paginateForStudent(User $user, Student $student, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        [$column, $direction] = $this->parseSort($sort);

        return Attendance::query()
            ->where('student_id', $student->getKey())
            ->whereHas('schedule.batch', fn (Builder $query): Builder => $query->where('tenant_id', $user->tenant_id))
            ->with([
                'student:id,batch_id,name',
                'schedule:id,batch_id,coach_id,session_date,start_time,end_time,location',
                'schedule.batch:id,tenant_id,name,age_category',
                'schedule.coach:id,name',
                'recorder:id,name',
            ])
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereHas('schedule', fn (Builder $scheduleQuery): Builder => $scheduleQuery->whereDate('session_date', '>=', $filters['date_from'])))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereHas('schedule', fn (Builder $scheduleQuery): Builder => $scheduleQuery->whereDate('session_date', '<=', $filters['date_to'])))
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LazyCollection<int, Attendance>
     */
    public function lazyForExport(User $user, array $filters): LazyCollection
    {
        return Attendance::query()
            ->whereHas('schedule.batch', fn (Builder $query): Builder => $query->where('tenant_id', $user->tenant_id))
            ->with([
                'student:id,batch_id,name',
                'schedule:id,batch_id,coach_id,session_date,start_time,end_time,location',
                'schedule.batch:id,tenant_id,name,age_category,coach_id',
                'recorder:id,name',
            ])
            ->when(isset($filters['schedule_id']), fn (Builder $query): Builder => $query->where('schedule_id', $filters['schedule_id']))
            ->when(isset($filters['student_id']), fn (Builder $query): Builder => $query->where('student_id', $filters['student_id']))
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereHas('schedule', fn (Builder $scheduleQuery): Builder => $scheduleQuery->whereDate('session_date', '>=', $filters['date_from'])))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereHas('schedule', fn (Builder $scheduleQuery): Builder => $scheduleQuery->whereDate('session_date', '<=', $filters['date_to'])))
            ->when(isset($filters['coach_id']), function (Builder $query) use ($filters): Builder {
                return $query->whereHas('schedule', function (Builder $scheduleQuery) use ($filters): void {
                    $scheduleQuery->where(function (Builder $accessibleQuery) use ($filters): void {
                        $accessibleQuery
                            ->where('coach_id', $filters['coach_id'])
                            ->orWhereHas('batch', fn (Builder $batchQuery): Builder => $batchQuery->where('coach_id', $filters['coach_id']));
                    });
                });
            })
            ->lazyById(500);
    }

    /**
     * @param  list<array{student_id: string, status: string, note?: string|null}>  $records
     * @return Collection<int, Attendance>
     */
    public function upsertForSchedule(Schedule $schedule, User $recorder, array $records): Collection
    {
        foreach ($records as $record) {
            Attendance::query()->updateOrCreate(
                [
                    'schedule_id' => $schedule->getKey(),
                    'student_id' => $record['student_id'],
                ],
                [
                    'status' => $record['status'],
                    'note' => $record['note'] ?? null,
                    'recorded_by' => $recorder->getKey(),
                    'recorded_at' => now(),
                ],
            );
        }

        return Attendance::query()
            ->where('schedule_id', $schedule->getKey())
            ->with(['student:id,batch_id,name', 'recorder:id,name'])
            ->orderBy('student_id')
            ->get();
    }

    /**
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['recorded_at', 'status', 'created_at'], true)) {
            $column = 'recorded_at';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
