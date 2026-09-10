<?php

namespace App\Filament\App\Resources\Announcements;

use App\Actions\Announcement\ArchiveAnnouncement;
use App\Actions\Announcement\PublishAnnouncement;
use App\Filament\App\Resources\TenantResource;
use App\Models\AgeClass;
use App\Models\Announcement;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Student;
use App\Models\User;
use App\Support\DocumentStorage;
use App\Support\ImageStorage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class AnnouncementResource extends TenantResource
{
    protected static ?string $model = Announcement::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Manajemen Konten';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Data Pengumuman';

    protected static ?string $modelLabel = 'Pengumuman';

    protected static ?string $pluralModelLabel = 'Pengumuman';

    protected static string $viewPermission = 'announcement.view';

    protected static ?string $createPermission = 'announcement.create';

    protected static ?string $updatePermission = 'announcement.update';

    protected static array $formFields = ['title_id' => 'text', 'content_id' => 'textarea', 'attachment_path' => ['type' => 'document', 'directory' => 'announcements/attachments'], 'status' => 'badge', 'published_at' => 'datetime', 'expires_at' => 'datetime'];

    protected static array $tableFields = ['title_id' => 'text', 'status' => 'badge', 'published_at' => 'datetime', 'expires_at' => 'datetime'];

    protected static array $filters = ['status' => ['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Diarsipkan']];

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('attachment_path')
                    ->label('Gambar')
                    ->state(fn (Announcement $record): ?string => static::imageAttachmentUrl($record))
                    ->imageSize(64)
                    ->square(),
                TextColumn::make('title_id')->label('Judul')->state(fn (Announcement $record): ?string => $record->translated('title'))->searchable(false)->sortable(false),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('published_at')->label('Dipublikasikan')->dateTime(),
                TextColumn::make('expires_at')->label('Berakhir')->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')->options(static::$filters['status']),
            ])
            ->recordActions([
                Action::make('viewAttachment')
                    ->label('Lihat lampiran')
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->tooltip('Lihat lampiran')
                    ->url(fn (Announcement $record): ?string => DocumentStorage::temporaryUrl($record->attachment_path))
                    ->openUrlInNewTab()
                    ->visible(fn (Announcement $record): bool => static::canView($record) && filled($record->attachment_path)),
                Action::make('editAnnouncement')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit pengumuman')
                    ->schema(static::announcementFormComponents())
                    ->fillForm(fn (Announcement $record): array => [
                        'status' => $record->status,
                        'title_id' => $record->translated('title'),
                        'content_id' => $record->translated('content'),
                        'attachment_path' => $record->attachment_path,
                        'expires_at' => $record->expires_at,
                    ])
                    ->visible(fn (Announcement $record): bool => $record->status === 'draft' && static::canEdit($record))
                    ->action(function (Announcement $record, array $data): void {
                        abort_unless(static::canEdit($record), 403);
                        unset($data['targets']);
                        if (($data['status'] ?? '') === 'published' && $record->status !== 'published') {
                            $data['published_at'] = now();
                        }
                        $record->update($data);
                    }),
                Action::make('publish')
                    ->label('Publikasikan')
                    ->color('success')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->iconButton()
                    ->tooltip('Publikasikan pengumuman')
                    ->requiresConfirmation()
                    ->visible(fn (Announcement $record): bool => $record->status === 'draft' && static::canPublish())
                    ->action(function (Announcement $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canPublish() && static::belongsToCurrentTenant($record), 403);

                        app(PublishAnnouncement::class)($record, $user);
                        Notification::make()->success()->title('Pengumuman dipublikasikan')->send();
                    }),
                Action::make('archive')
                    ->label('Arsipkan')
                    ->color('warning')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->iconButton()
                    ->tooltip('Arsipkan pengumuman')
                    ->requiresConfirmation()
                    ->visible(fn (Announcement $record): bool => $record->status === 'published' && static::canArchive())
                    ->action(function (Announcement $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canArchive() && static::belongsToCurrentTenant($record), 403);

                        app(ArchiveAnnouncement::class)($record, $user);
                        Notification::make()->success()->title('Pengumuman diarsipkan')->send();
                    }),
                Action::make('deleteDraft')
                    ->label('Hapus draft')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip('Hapus draft')
                    ->requiresConfirmation()
                    ->visible(fn (Announcement $record): bool => $record->status === 'draft' && static::canDeleteDraft())
                    ->action(function (Announcement $record): void {
                        abort_unless(static::canDeleteDraft() && $record->status === 'draft', 403);
                        $record->delete();
                    }),
            ]);
    }

    /** @return array<int, Component> */
    public static function announcementFormComponents(): array
    {
        return [
            Select::make('status')
                ->label('Status')
                ->options([
                    'draft' => 'Draf',
                    'published' => 'Terbit',
                    'archived' => 'Diarsipkan',
                ])
                ->default('draft')
                ->required(),
            TextInput::make('title_id')->label('Judul')->required()->maxLength(200),
            Textarea::make('content_id')->label('Konten')->required()->rows(4),
            FileUpload::make('attachment_path')
                ->label('Lampiran')
                ->disk('s3')
                ->visibility('private')
                ->maxSize(DocumentStorage::MAX_SIZE_KB)
                ->acceptedFileTypes(DocumentStorage::acceptedMimeTypes())
                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => static::storeAttachment($file))
                ->dehydrateStateUsing(fn (mixed $state): mixed => DocumentStorage::guardPath($state, 'announcements/attachments')),
            DateTimePicker::make('expires_at')->label('Berakhir')->nullable(),
            Repeater::make('targets')
                ->label('Target Pengumuman')
                ->schema([
                    Select::make('target_type')->label('Target')->options([
                        'all' => 'Semua',
                        'role' => 'Role',
                        'age_class' => 'Age Class',
                        'squad' => 'Squad',
                        'student' => 'Student',
                        'employee' => 'Official',
                    ])->required()->live(),
                    Select::make('target_id')->label('Pilih Target')
                        ->nullable()
                        ->searchable()
                        ->options(function (Get $get) {
                            $tenantId = auth()->user()?->tenant_id;

                            return match ($get('target_type')) {
                                'role' => Role::where('tenant_id', $tenantId)->pluck('name', 'id')->toArray(),
                                'age_class' => AgeClass::where('tenant_id', $tenantId)->pluck('name', 'id')->toArray(),
                                'squad' => Squad::where('tenant_id', $tenantId)->pluck('name', 'id')->toArray(),
                                'student' => Student::where('tenant_id', $tenantId)->pluck('name', 'id')->toArray(),
                                'employee' => Employee::where('tenant_id', $tenantId)->with('user')->get()->mapWithKeys(fn (Employee $employee): array => [$employee->id => $employee->full_name])->toArray(),
                                default => [],
                            };
                        })
                        ->visible(fn (Get $get) => $get('target_type') !== 'all' && $get('target_type') !== null),
                ])
                ->defaultItems(1)
                ->addActionLabel('Tambah Target'),
        ];
    }

    private static function imageAttachmentUrl(Announcement $record): ?string
    {
        $path = $record->attachment_path;

        if (blank($path) || ! Str::endsWith(Str::lower($path), ['.jpg', '.jpeg', '.png', '.webp'])) {
            return null;
        }

        return DocumentStorage::temporaryUrl($path, mimeType: static::imageAttachmentMimeType($path));
    }

    private static function imageAttachmentMimeType(string $path): string
    {
        return match (Str::lower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => 'image/webp',
        };
    }

    private static function storeAttachment(TemporaryUploadedFile $file): string
    {
        return ImageStorage::isImage($file)
            ? ImageStorage::storeWithVisibility($file, 'announcements/attachments', 'private')
            : DocumentStorage::store($file, 'announcements/attachments');
    }

    public static function getRelations(): array
    {
        return [RelationManagers\AnnouncementTargetsRelationManager::class];
    }

    private static function canPublish(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('announcement.publish'));
    }

    private static function canArchive(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('announcement.archive'));
    }

    private static function canDeleteDraft(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('announcement.delete_draft'));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAnnouncements::route('/'),
            'view' => Pages\ViewAnnouncement::route('/{record}'),
        ];
    }
}
