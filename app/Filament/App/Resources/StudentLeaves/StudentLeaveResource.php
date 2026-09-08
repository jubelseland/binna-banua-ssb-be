<?php

namespace App\Filament\App\Resources\StudentLeaves;

use App\Actions\Leave\ReviewStudentLeaveByAdmin;
use App\Actions\Leave\ReviewStudentLeaveByCoach;
use App\Filament\App\Resources\TenantResource;
use App\Jobs\AutoApproveStudentLeave;
use App\Models\StudentLeaveRequest;
use App\Models\User;
use App\Support\StudentValueLabel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class StudentLeaveResource extends TenantResource
{
    protected static ?string $model = StudentLeaveRequest::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Siswa';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Izin Siswa';

    protected static ?string $modelLabel = 'Izin Siswa';

    protected static ?string $pluralModelLabel = 'Izin Siswa';

    protected static string $viewPermission = 'student_leave.view';

    protected static ?string $updatePermission = 'student_leave.review';

    protected static array $formFields = ['student_id' => ['type' => 'relation', 'model' => 'App\Models\Student', 'display' => 'name'], 'start_date' => 'date', 'end_date' => 'date', 'reason' => 'textarea', 'status' => 'badge', 'coach_review_notes' => 'textarea', 'admin_review_notes' => 'textarea'];

    protected static array $tableFields = ['student.name' => 'text', 'start_date' => 'date', 'end_date' => 'date', 'status' => 'badge', 'approval_source' => 'badge'];

    protected static array $filters = ['status' => ['submitted' => 'Diajukan', 'coach_approved' => 'Disetujui Coach', 'approved' => 'Disetujui Admin', 'rejected' => 'Ditolak', 'auto_approved' => 'Disetujui otomatis']];

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->columns([
                TextColumn::make('student.name')->label('Siswa')->searchable()->sortable(),
                TextColumn::make('start_date')->label('Mulai')->date()->sortable(),
                TextColumn::make('end_date')->label('Selesai')->date()->sortable(),
                TextColumn::make('status')->label('Status')->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::status($state))->badge(),
                TextColumn::make('approval_source')->label('Sumber persetujuan')->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::source($state))->badge(),
            ])
            ->recordActions([
                Action::make('coachApprove')
                    ->label('Setujui Coach')
                    ->color('success')
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canCoachReview($record))
                    ->action(function (StudentLeaveRequest $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canCoachReview($record), 403);

                        $reviewed = app(ReviewStudentLeaveByCoach::class)($record, $user, true);
                        AutoApproveStudentLeave::dispatch((string) $reviewed->id)->delay(now()->addMinutes(10));

                        Notification::make()->success()->title('Izin siswa disetujui Coach')->send();
                    }),
                Action::make('coachReject')
                    ->label('Tolak Coach')
                    ->color('danger')
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canCoachReview($record))
                    ->action(function (StudentLeaveRequest $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canCoachReview($record), 403);

                        app(ReviewStudentLeaveByCoach::class)($record, $user, false);

                        Notification::make()->success()->title('Izin siswa ditolak Coach')->send();
                    }),
                Action::make('adminApprove')
                    ->label('Setujui Admin')
                    ->color('success')
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canAdminReview($record, true))
                    ->action(function (StudentLeaveRequest $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canAdminReview($record, true), 403);

                        app(ReviewStudentLeaveByAdmin::class)($record, $user, true);

                        Notification::make()->success()->title('Izin siswa disetujui Admin')->send();
                    }),
                Action::make('adminReject')
                    ->label('Tolak Admin')
                    ->color('danger')
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canAdminReview($record, false))
                    ->action(function (StudentLeaveRequest $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canAdminReview($record, false), 403);

                        app(ReviewStudentLeaveByAdmin::class)($record, $user, false);

                        Notification::make()->success()->title('Izin siswa ditolak Admin')->send();
                    }),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user instanceof User && static::isCoachScoped($user)) {
            $coachProfileId = $user->coachProfile?->getKey();

            if ($coachProfileId === null) {
                return $query->whereKey('__no_coach_scope__');
            }

            $query->whereHas('student.squadMemberships', function (Builder $membershipQuery) use ($coachProfileId): void {
                $membershipQuery
                    ->where('status', 'active')
                    ->whereHas('squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery
                        ->active()
                        ->where('coach_profile_id', $coachProfileId));
            });
        }

        return $query;
    }

    private static function canCoachReview(Model $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && static::isCoachScoped($user)
            && ($user->hasRole('admin') || $user->hasPermission('student_leave.review'))
            && $record->getAttribute('status') === 'submitted';
    }

    private static function canAdminReview(Model $record, bool $approve): bool
    {
        $user = auth()->user();
        $permission = $approve ? 'student_leave.admin_approve' : 'student_leave.admin_reject';

        return $user instanceof User
            && ($user->hasRole('admin') || $user->hasPermission($permission))
            && $record->getAttribute('status') === 'coach_approved';
    }

    protected static function recordIsAccessible(Model $record): bool
    {
        return static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageStudentLeaves::route('/'),
        ];
    }
}
