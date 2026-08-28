<?php

namespace App\Repositories\Contracts;

use App\Models\Student;
use App\Models\User;

interface StudentDashboardRepositoryInterface
{
    /** @return array{total:int, hadir:int, izin:int, sakit:int, alpa:int, attendance_rate:float} */
    public function attendanceSummary(User $user, Student $student): array;

    /** @return array{total:int, average_score:float|null, latest_score:int|null} */
    public function assessmentSummary(User $user, Student $student): array;

    /** @return array{participations_count:int, results_count:int, wins_count:int, draws_count:int, losses_count:int} */
    public function tournamentSummary(User $user, Student $student): array;
}
