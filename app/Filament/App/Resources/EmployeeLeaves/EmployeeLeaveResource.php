<?php

namespace App\Filament\App\Resources\EmployeeLeaves;

use App\Actions\Leave\ReviewEmployeeLeave;
use App\Filament\App\Resources\TenantResource;
use App\Models\Employee;
use App\Models\EmployeeLeaveRequest;
use App\Models\User;
use App\Services\EmployeeLeaveService;
use App\Support\DocumentStorage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class EmployeeLeaveResource extends TenantResource
{
    protected static ?string $model = EmployeeLeaveRequest::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Personel';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Izin Official & Pelatih';

    protected static ?string $modelLabel = 'Izin Official & Pelatih';

    protected static ?string $pluralModelLabel = 'Izin Official & Pelatih';

    protected static string $viewPermission = 'employee_leave.view';

    protected static ?string $createPermission = 'employee_leave.create';

    protected static ?string $updatePermission = 'employee_leave.approve';

    protected static array $formFields = ['employee_id' => ['type' => 'relation', 'model' => 'App\Models\Employee', 'display' => 'full_name'], 'start_date' => 'date', 'end_date' => 'date', 'reason' => 'textarea', 'status' => 'badge', 'review_notes' => 'textarea'];

    protected static array $tableFields = ['employee.full_name' => 'text', 'start_date' => 'date', 'end_date' => 'date', 'status' => 'badge'];

    protected static array $filters = ['status' => ['submitted' => 'Diajukan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']];

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->columns([
                TextColumn::make('employee.full_name')->label('Official atau pelatih')->searchable()->sortable(),
                TextColumn::make('start_date')->label('Mulai')->date()->sortable(),
                TextColumn::make('end_date')->label('Selesai')->date()->sortable(),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(static::$filters['status']),
                static::employeeRoleFilter(),
            ])
            ->recordActions([
                Action::make('viewAttachment')
                    ->label('Lihat lampiran')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (EmployeeLeaveRequest $record): ?string => DocumentStorage::temporaryUrl($record->attachment_path))
                    ->openUrlInNewTab()
                    ->visible(fn (EmployeeLeaveRequest $record): bool => static::canView($record) && filled($record->attachment_path)),
                Action::make('approve')
                    ->label('Setujui')
                    ->color('success')
                    ->visible(fn (EmployeeLeaveRequest $record): bool => static::canReview($record, true))
                    ->action(function (EmployeeLeaveRequest $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canReview($record, true), 403);

                        app(ReviewEmployeeLeave::class)($record, $user, true);

                        Notification::make()->success()->title('Izin Official disetujui')->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->visible(fn (EmployeeLeaveRequest $record): bool => static::canReview($record, false))
                    ->action(function (EmployeeLeaveRequest $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canReview($record, false), 403);

                        app(ReviewEmployeeLeave::class)($record, $user, false);

                        Notification::make()->success()->title('Izin Official ditolak')->send();
                    }),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::createFormComponents());
    }

    /** @return array<int, Component> */
    public static function createFormComponents(): array
    {
        return [
            Select::make('employee_id')
                ->label('Official')
                ->options(fn (): array => Employee::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderBy('full_name')
                    ->pluck('full_name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->visible(fn (): bool => auth()->user()?->hasRole('admin') === true)
                ->nullable(),
            DatePicker::make('start_date')->label('Mulai')->required(),
            DatePicker::make('end_date')->label('Selesai')->required()->afterOrEqual('start_date'),
            Textarea::make('reason')->label('Alasan')->required()->rows(3),
            FileUpload::make('attachment_path')
                ->label('Lampiran')
                ->disk('s3')
                ->visibility('private')
                ->maxSize(DocumentStorage::MAX_SIZE_KB)
                ->acceptedFileTypes(DocumentStorage::acceptedMimeTypes())
                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => DocumentStorage::store($file, 'employees/leaves'))
                ->dehydrateStateUsing(fn (mixed $state): mixed => DocumentStorage::guardPath($state, 'employees/leaves')),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->hasRole('admin') && ! $user->hasPermission('employee_leave.view')) {
            return parent::getEloquentQuery()->whereKey('__no_leave_access__');
        }

        return app(EmployeeLeaveService::class)->queryForWeb($user);
    }

    protected static function recordIsAccessible(Model $record): bool
    {
        $user = auth()->user();

        return $user instanceof User && static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    private static function canReview(Model $record, bool $approve): bool
    {
        $user = auth()->user();
        $permission = $approve ? 'employee_leave.approve' : 'employee_leave.reject';

        return $user instanceof User
            && (string) $record->getAttribute('tenant_id') === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission($permission))
            && $record->getAttribute('status') === 'submitted';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageEmployeeLeaves::route('/'),
        ];
    }
}
