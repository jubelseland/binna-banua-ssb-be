<?php

namespace App\Repositories\Eloquent;

use App\Models\Attendance;
use App\Models\SkillAssessment;
use App\Models\Student;
use App\Models\TournamentParticipant;
use App\Models\TournamentResult;
use App\Models\User;
use App\Repositories\Contracts\StudentDashboardRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class EloquentStudentDashboardRepository implements StudentDashboardRepositoryInterface
{
    public function attendanceSummary(User $user, Student $student): array
    {
        $summary = Attendance::query()
            ->where('student_id', $student->getKey())
            ->whereHas('schedule.batch', fn (Builder $query): Builder => $query->where('tenant_id', $user->tenant_id))
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir")
            ->selectRaw("SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin")
            ->selectRaw("SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit")
            ->selectRaw("SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa")
            ->first();

        $total = (int) ($summary?->total ?? 0);
        $hadir = (int) ($summary?->hadir ?? 0);

        return [
            'total' => $total,
            'hadir' => $hadir,
            'izin' => (int) ($summary?->izin ?? 0),
            'sakit' => (int) ($summary?->sakit ?? 0),
            'alpa' => (int) ($summary?->alpa ?? 0),
            'attendance_rate' => $total === 0 ? 0.0 : round($hadir / $total * 100, 2),
        ];
    }

    public function assessmentSummary(User $user, Student $student): array
    {
        $summary = SkillAssessment::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('student_id', $student->getKey())
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('AVG(score) as average_score')
            ->first();
        $latestScore = SkillAssessment::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('student_id', $student->getKey())
            ->latest('assessment_date')
            ->latest('created_at')
            ->value('score');

        return [
            'total' => (int) ($summary?->total ?? 0),
            'average_score' => $summary?->average_score === null ? null : round((float) $summary->average_score, 2),
            'latest_score' => $latestScore === null ? null : (int) $latestScore,
        ];
    }

    public function tournamentSummary(User $user, Student $student): array
    {
        $participantQuery = TournamentParticipant::query()
            ->where('student_id', $student->getKey())
            ->whereHas('tournament', fn (Builder $query): Builder => $query->where('tenant_id', $user->tenant_id));
        $resultQuery = TournamentResult::query()
            ->where('student_id', $student->getKey())
            ->whereHas('tournament', fn (Builder $query): Builder => $query->where('tenant_id', $user->tenant_id));

        return [
            'participations_count' => $participantQuery->count(),
            'results_count' => $resultQuery->count(),
            'wins_count' => (clone $resultQuery)->where('result', 'menang')->count(),
            'draws_count' => (clone $resultQuery)->where('result', 'seri')->count(),
            'losses_count' => (clone $resultQuery)->where('result', 'kalah')->count(),
        ];
    }
}
