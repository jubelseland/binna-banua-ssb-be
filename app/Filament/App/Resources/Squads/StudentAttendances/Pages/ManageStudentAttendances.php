<?php

namespace App\Filament\App\Resources\Squads\StudentAttendances\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\Squads\StudentAttendances\StudentAttendanceResource;
use App\Filament\App\Widgets\StudentAttendanceSummaryStats;
use App\Models\Student;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\TrainingSessionService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ManageStudentAttendances extends ManageTenantRecords
{
    protected static string $resource = StudentAttendanceResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [StudentAttendanceSummaryStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recordAttendance')
                ->label('Catat Absensi')
                ->schema(StudentAttendanceResource::createFormComponents())
                ->visible(fn (): bool => StudentAttendanceResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    $session = TrainingSession::query()->where('tenant_id', $user->tenant_id)->whereKey($data['training_session_id'])->first();
                    $student = Student::query()->where('tenant_id', $user->tenant_id)->whereKey($data['student_id'])->first();
                    abort_unless($session instanceof TrainingSession && $student instanceof Student, 404);
                    app(TrainingSessionService::class)->recordStudentAttendance($user, $session, $student, $data);
                    Notification::make()->success()->title('Absensi siswa dicatat')->send();
                }),
        ];
    }
}
