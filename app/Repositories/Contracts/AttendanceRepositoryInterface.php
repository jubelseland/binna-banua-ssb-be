<?php

namespace App\Repositories\Contracts;

use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

interface AttendanceRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Attendance>
     */
    public function paginateForSchedule(Schedule $schedule, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Attendance>
     */
    public function paginateForStudent(User $user, Student $student, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     * @return LazyCollection<int, Attendance>
     */
    public function lazyForExport(User $user, array $filters): LazyCollection;

    /**
     * @param  list<array{student_id: string, status: string, note?: string|null}>  $records
     * @return Collection<int, Attendance>
     */
    public function upsertForSchedule(Schedule $schedule, User $recorder, array $records): Collection;
}
