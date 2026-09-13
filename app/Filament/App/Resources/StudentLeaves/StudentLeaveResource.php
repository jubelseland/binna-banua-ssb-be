<?php

namespace App\Filament\App\Resources\StudentLeaves;

use App\Actions\Leave\ReviewStudentLeaveByAdmin;
use App\Actions\Leave\ReviewStudentLeaveByCoach;
use App\Filament\App\Resources\TenantResource;
use App\Models\Student;
use App\Models\StudentLeaveRequest;
use App\Models\User;
use App\Support\DocumentStorage;
use App\Support\StudentValueLabel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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

    protected static array $tableFields = ['student.name' => 'text', 'start_date' => 'date', 'end_date' => 'date', 'status' => 'badge'];

    protected static array $filters = ['status' => ['submitted' => 'Diajukan', 'coach_approved' => 'Menunggu Admin', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']];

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
                ->options(fn (?StudentLeaveRequest $record): array => static::editStatusOptions($record))
                ->required()
                ->disabled(fn (): bool => ! static::canAdminEditReview())
                ->dehydrated(fn (): bool => static::canAdminEditReview())
                ->helperText('Admin dapat memperbarui status melalui formulir ini atau tombol review di tabel.'),
            Textarea::make('coach_review_notes')
                ->label('Catatan review pelatih')
                ->disabled()
                ->dehydrated(false)
                ->rows(3),
            Textarea::make('admin_review_notes')
                ->label('Catatan review admin')
                ->disabled(fn (): bool => ! static::canAdminEditReview())
                ->dehydrated(fn (): bool => static::canAdminEditReview())
                ->rows(3),
            FileUpload::make('attachment_path')
                ->label('Lampiran')
                ->disk('s3')
                ->visibility('private')
                ->imagePreviewHeight('320px')
                ->openable()
                ->maxSize(DocumentStorage::MAX_SIZE_KB)
                ->acceptedFileTypes(DocumentStorage::acceptedMimeTypes())
                ->disabled(fn (): bool => ! static::canAdminEditReview())
                ->dehydrated(fn (): bool => static::canAdminEditReview())
                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => DocumentStorage::store($file, 'students/leaves'))
                ->dehydrateStateUsing(fn (mixed $state): mixed => DocumentStorage::guardPath($state, 'students/leaves')),
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return static::$filters['status'];
    }

    private static function approvalLabel(StudentLeaveRequest $record): string
    {
        if ($record->status === 'submitted') {
            return 'Menunggu Persetujuan';
        }

        if ($record->status === 'coach_approved') {
            return 'Disetujui Coach';
        }

        if ($record->admin_reviewed_at !== null) {
            return $record->status === 'approved' ? 'Disetujui Admin' : 'Ditolak Admin';
        }

        if ($record->coach_reviewed_at !== null) {
            return $record->status === 'rejected' ? 'Ditolak Coach' : 'Disetujui Coach';
        }

        return $record->status === 'approved' ? 'Disetujui' : 'Ditolak';
    }

    private static function approvalColor(StudentLeaveRequest $record): string
    {
        return match (static::approvalLabel($record)) {
            'Disetujui Coach', 'Disetujui Admin', 'Disetujui' => 'success',
            'Ditolak Coach', 'Ditolak Admin', 'Ditolak' => 'danger',
            'Menunggu Persetujuan' => 'warning',
            default => 'gray',
        };
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->columns([
                TextColumn::make('student.name')->label('Siswa')->searchable()->sortable(),
                TextColumn::make('start_date')->label('Mulai')->date()->sortable(),
                TextColumn::make('end_date')->label('Selesai')->date()->sortable(),
                TextColumn::make('approval_status')
                    ->label('Persetujuan')
                    ->state(fn (StudentLeaveRequest $record): string => static::approvalLabel($record))
                    ->badge()
                    ->color(fn (StudentLeaveRequest $record): string => static::approvalColor($record)),
                TextColumn::make('coachReviewedBy.email')
                    ->label('Direview Coach')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('adminReviewedBy.email')
                    ->label('Direview Admin')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('coach_reviewed_at')
                    ->label('Waktu review Coach')
                    ->dateTime('d M Y, H:i')
                    ->timezone(fn (): string => static::tenantTimezone())
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('admin_reviewed_at')
                    ->label('Waktu review Admin')
                    ->dateTime('d M Y, H:i')
                    ->timezone(fn (): string => static::tenantTimezone())
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('coach_review_notes')
                    ->label('Catatan review Coach')
                    ->limit(40)
                    ->wrap()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('admin_review_notes')
                    ->label('Catatan review Admin')
                    ->limit(40)
                    ->wrap()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('attachment_path')
                    ->label('Lampiran')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? 'Tersedia' : '-')
                    ->icon(fn (?string $state): ?Heroicon => filled($state) ? Heroicon::OutlinedPaperClip : null)
                    ->color(fn (?string $state): string => filled($state) ? 'info' : 'gray')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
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

                        DB::transaction(function () use ($record, $data): void {
                            $currentStatus = (string) $record->getAttribute('status');
                            $requestedStatus = (string) ($data['status'] ?? $currentStatus);
                            $adminReviewNotes = $data['admin_review_notes'] ?? $record->getAttribute('admin_review_notes');

                            if ($requestedStatus !== $currentStatus) {
                                $user = auth()->user();

                                if (! $user instanceof User
                                    || ! in_array($requestedStatus, ['approved', 'rejected'], true)
                                    || ! static::canAdminReview($record, $requestedStatus === 'approved')) {
                                    throw ValidationException::withMessages([
                                        'status' => 'Status izin hanya dapat diubah melalui review Admin yang sesuai.',
                                    ]);
                                }

                                app(ReviewStudentLeaveByAdmin::class)($record, $user, $requestedStatus === 'approved', $adminReviewNotes);
                            } elseif (static::canAdminEditReview() && array_key_exists('admin_review_notes', $data)) {
                                $record->update(['admin_review_notes' => $adminReviewNotes]);
                            }

                            $record->update(Arr::only($data, ['start_date', 'end_date', 'reason', 'attachment_path']));
                        });
                    }),
                Action::make('viewAttachment')
                    ->label('Lihat lampiran')
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->tooltip('Lihat lampiran')
                    ->url(fn (StudentLeaveRequest $record): ?string => static::attachmentUrl($record))
                    ->openUrlInNewTab()
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canView($record) && filled($record->attachment_path)),
                Action::make('coachApprove')
                    ->label('Setujui Pelatih')
                    ->color('success')
                    ->visible(fn (StudentLeaveRequest $record): bool => static::canCoachReview($record))
                    ->action(function (StudentLeaveRequest $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canCoachReview($record), 403);

                        app(ReviewStudentLeaveByCoach::class)($record, $user, true);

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
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->tooltip('Setujui izin oleh Admin')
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
                    ->icon(Heroicon::OutlinedXCircle)
                    ->tooltip('Tolak izin oleh Admin')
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

        return $query->with(['student', 'coachReviewedBy', 'adminReviewedBy']);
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
            && $record->getAttribute('status') === 'coach_approved';
    }

    public static function canEdit(Model $record): bool
    {
        if (! parent::canEdit($record) || ! $record instanceof StudentLeaveRequest) {
            return false;
        }

        $user = auth()->user();

        return $user instanceof User
            && ($user->hasRole('admin') || $record->getAttribute('status') === 'submitted');
    }

    private static function canAdminEditReview(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ($user->hasRole('admin')
                || $user->hasPermission('student_leave.admin_approve')
                || $user->hasPermission('student_leave.admin_reject'));
    }

    /** @return array<string, string> */
    private static function editStatusOptions(?StudentLeaveRequest $record): array
    {
        if (! static::canAdminEditReview() || ! $record instanceof StudentLeaveRequest) {
            return static::statusOptions();
        }

        $options = [
            (string) $record->status => static::statusOptions()[$record->status] ?? StudentValueLabel::status($record->status),
        ];

        if ($record->status === 'coach_approved') {
            $options['approved'] = static::statusOptions()['approved'];
            $options['rejected'] = static::statusOptions()['rejected'];
        }

        return $options;
    }

    private static function attachmentUrl(StudentLeaveRequest $record): ?string
    {
        $path = $record->attachment_path;

        if (blank($path)) {
            return null;
        }

        if (! Str::endsWith(Str::lower($path), ['.jpg', '.jpeg', '.png', '.webp', '.gif'])) {
            return DocumentStorage::temporaryUrl($path);
        }

        $mimeType = match (Str::lower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            default => 'image/webp',
        };

        return DocumentStorage::temporaryUrl($path, basename($path), $mimeType);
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
