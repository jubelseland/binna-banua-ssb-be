<?php

namespace App\Filament\App\Resources\StudentLeaves;

use App\Actions\Leave\ReviewStudentLeaveByAdmin;
use App\Actions\Leave\ReviewStudentLeaveByCoach;
use App\Filament\App\Resources\TenantResource;
use App\Jobs\AutoApproveStudentLeave;
use App\Models\Student;
use App\Models\StudentLeaveRequest;
use App\Models\User;
use App\Support\StudentValueLabel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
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

    protected static array $tableFields = ['student.name' => 'text', 'start_date' => 'date', 'end_date' => 'date', 'status' => 'badge', 'approval_source' => 'badge'];

    protected static array $filters = ['status' => ['submitted' => 'Diajukan', 'coach_approved' => 'Disetujui Pelatih', 'approved' => 'Disetujui Admin', 'rejected' => 'Ditolak', 'auto_approved' => 'Disetujui otomatis']];

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::formComponents());
    }

    /** @return array<int, Component> */
    public static function formComponents(): array
    {
        return [
            Select::make('student_id')
                ->label('Siswa')
                ->options(fn (): array => Student::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->disabled()
                ->dehydrated(false)
                ->helperText('Siswa tidak dapat diubah dari formulir ini.'),
            DatePicker::make('start_date')
                ->label('Tanggal mulai')
                ->native(false)
                ->required(),
            DatePicker::make('end_date')
                ->label('Tanggal selesai')
                ->native(false)
                ->required()
                ->afterOrEqual('start_date'),
            Textarea::make('reason')
                ->label('Alasan')
                ->required()
                ->minLength(3)
                ->maxLength(2000)
                ->rows(4),
            Select::make('status')
                ->label('Status')
                ->options(static::statusOptions())
                ->disabled()
                ->dehydrated(false)
                ->helperText('Status diubah melalui proses persetujuan.'),
            Textarea::make('coach_review_notes')
                ->label('Catatan review pelatih')
                ->disabled()
                ->dehydrated(false)
                ->rows(3),
            Textarea::make('admin_review_notes')
                ->label('Catatan review admin')
                ->disabled()
                ->dehydrated(false)
                ->rows(3),
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return static::$filters['status'];
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->columns([
                TextColumn::make('student.name')->label('Siswa')->searchable()->sortable(),
                TextColumn::make('start_date')->label('Mulai')->date()->sortable(),
                TextColumn::make('end_date')->label('Selesai')->date()->sortable(),
                TextColumn::make('status')->label('Status')->formatStateUsing(fn (?string $state): ?string => static::statusOptions()[$state] ?? StudentValueLabel::status($state))->badge(),
                TextColumn::make('approval_source')->label('Sumber persetujuan')->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::source($state))->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(static::statusOptions()),
                static::dateRangeFilter(),
            ], FiltersLayout::BeforeContentCollapsible)
            ->filtersFormColumns(1)
            ->filtersFormWidth(Width::Small)
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canEdit($record))
                    ->successNotificationTitle('Izin siswa berhasil diperbarui')
                    ->using(function (StudentLeaveRequest $record, array $data): void {
                        abort_unless(static::canEdit($record), 403);

                        $record->update(Arr::only($data, ['start_date', 'end_date', 'reason']));
                    }),
                Action::make('coachApprove')
                    ->label('Setujui Pelatih')
                    ->color('success')
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canCoachReview($record))
                    ->action(function (StudentLeaveRequest $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canCoachReview($record), 403);

                        $reviewed = app(ReviewStudentLeaveByCoach::class)($record, $user, true);
                        AutoApproveStudentLeave::dispatch((string) $reviewed->id)->delay(now()->addMinutes(10));

                        Notification::make()->success()->title('Izin siswa disetujui Pelatih')->send();
                    }),
                Action::make('coachReject')
                    ->label('Tolak Pelatih')
                    ->color('danger')
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canCoachReview($record))
                    ->action(function (StudentLeaveRequest $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canCoachReview($record), 403);

                        app(ReviewStudentLeaveByCoach::class)($record, $user, false);

                        Notification::make()->success()->title('Izin siswa ditolak Pelatih')->send();
                    }),
                Action::make('adminApprove')
                    ->label('Setujui oleh Admin')
                    ->color('success')
                    ->requiresConfirmation()
                    ->schema([
                        Textarea::make('admin_review_notes')
                            ->label('Catatan persetujuan')
                            ->maxLength(1000)
                            ->rows(3),
                    ])
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canAdminReview($record, true))
                    ->action(function (StudentLeaveRequest $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canAdminReview($record, true), 403);

                        app(ReviewStudentLeaveByAdmin::class)($record, $user, true, $data['admin_review_notes'] ?? null);

                        Notification::make()->success()->title('Izin siswa disetujui Admin')->send();
                    }),
                Action::make('adminReject')
                    ->label('Tolak oleh Admin')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->schema([
                        Textarea::make('admin_review_notes')
                            ->label('Alasan penolakan')
                            ->required()
                            ->minLength(3)
                            ->maxLength(1000)
                            ->rows(3),
                    ])
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canAdminReview($record, false))
                    ->action(function (StudentLeaveRequest $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canAdminReview($record, false), 403);

                        app(ReviewStudentLeaveByAdmin::class)($record, $user, false, $data['admin_review_notes'] ?? null);

                        Notification::make()->success()->title('Izin siswa ditolak Admin')->send();
                    }),
            ])
            ->poll('10s');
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

    public static function dateRangeFilter(): Filter
    {
        return Filter::make('date_range')
            ->label('Rentang tanggal')
            ->schema([
                DatePicker::make('date_from')->label('Dari tanggal')->native(false),
                DatePicker::make('date_until')->label('Sampai tanggal')->native(false)->afterOrEqual('date_from'),
            ])
            ->columns(1)
            ->query(fn (Builder $query, array $data): Builder => static::applyDateRangeFilter($query, $data))
            ->indicateUsing(fn (array $data): array => static::dateRangeIndicators($data));
    }

    /** @param array<string, mixed>|string|null $dateFrom */
    public static function applyDateRangeFilter(Builder $query, array | string | null $dateFrom, ?string $dateUntil = null): Builder
    {
        if (is_array($dateFrom)) {
            $data = $dateFrom;
            $dateFrom = $data['date_from'] ?? $data['from'] ?? null;
            $dateUntil = $data['date_until'] ?? $data['until'] ?? null;
        }

        return $query->when(
            filled($dateFrom) || filled($dateUntil),
            fn (Builder $leaveQuery): Builder => $leaveQuery
                ->when(filled($dateFrom), fn (Builder $query): Builder => $query->whereDate('end_date', '>=', $dateFrom))
                ->when(filled($dateUntil), fn (Builder $query): Builder => $query->whereDate('start_date', '<=', $dateUntil)),
        );
    }

    public static function applyStatusFilter(Builder $query, ?string $status): Builder
    {
        return $query->when(filled($status), fn (Builder $statusQuery): Builder => $statusQuery->where('status', $status));
    }

    /** @return array<int, string> */
    private static function dateRangeIndicators(array $data): array
    {
        $from = $data['date_from'] ?? null;
        $until = $data['date_until'] ?? null;

        if (blank($from) && blank($until)) {
            return [];
        }

        return ['Tanggal: ' . ($from ?: 'awal') . ' s/d ' . ($until ?: 'akhir')];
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
            && in_array($record->getAttribute('status'), ['submitted', 'coach_approved'], true);
    }

    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record)
            && $record instanceof StudentLeaveRequest
            && $record->getAttribute('status') === 'submitted';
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
