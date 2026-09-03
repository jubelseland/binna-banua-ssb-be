<?php

namespace App\Filament\App\Resources\Announcements;

use App\Actions\Announcement\ArchiveAnnouncement;
use App\Actions\Announcement\PublishAnnouncement;
use App\Filament\App\Resources\TenantResource;
use App\Models\Announcement;
use App\Models\User;
use App\Support\DocumentStorage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class AnnouncementResource extends TenantResource
{
    protected static ?string $model = Announcement::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Content Management';

    protected static ?string $navigationLabel = 'Announcement';

    protected static ?string $modelLabel = 'Announcement';

    protected static ?string $pluralModelLabel = 'Announcement';

    protected static string $viewPermission = 'announcement.view';

    protected static ?string $createPermission = 'announcement.create';

    protected static ?string $updatePermission = 'announcement.update';

    protected static array $formFields = ['title_indonesian' => 'text', 'content_indonesian' => 'textarea', 'title_english' => 'text', 'content_english' => 'textarea', 'attachment_path' => ['type' => 'document', 'directory' => 'announcements/attachments'], 'status' => 'badge', 'published_at' => 'datetime', 'expires_at' => 'datetime'];

    protected static array $tableFields = ['title_indonesian' => 'text', 'title_english' => 'text', 'status' => 'badge', 'published_at' => 'datetime', 'expires_at' => 'datetime'];

    protected static array $filters = ['status' => ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']];

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title_indonesian')->label('Judul Indonesia')->searchable()->sortable(),
                TextColumn::make('title_english')->label('English title')->searchable(),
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
                    ->url(fn (Announcement $record): ?string => DocumentStorage::temporaryUrl($record->attachment_path))
                    ->openUrlInNewTab()
                    ->visible(fn (Announcement $record): bool => static::canView($record) && filled($record->attachment_path)),
                Action::make('editAnnouncement')
                    ->label('Edit')
                    ->schema(static::announcementFormComponents())
                    ->fillForm(fn (Announcement $record): array => $record->toArray())
                    ->visible(fn (Announcement $record): bool => $record->status === 'draft' && static::canEdit($record))
                    ->action(function (Announcement $record, array $data): void {
                        abort_unless(static::canEdit($record), 403);
                        $record->update($data);
                    }),
                Action::make('publish')
                    ->label('Publish')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Announcement $record): bool => $record->status === 'draft' && static::canPublish())
                    ->action(function (Announcement $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canPublish() && static::belongsToCurrentTenant($record), 403);

                        app(PublishAnnouncement::class)($record, $user);
                        Notification::make()->success()->title('Announcement dipublikasikan')->send();
                    }),
                Action::make('archive')
                    ->label('Archive')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Announcement $record): bool => $record->status === 'published' && static::canArchive())
                    ->action(function (Announcement $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canArchive() && static::belongsToCurrentTenant($record), 403);

                        app(ArchiveAnnouncement::class)($record, $user);
                        Notification::make()->success()->title('Announcement diarsipkan')->send();
                    }),
                Action::make('deleteDraft')
                    ->label('Hapus draft')
                    ->color('danger')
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
            TextInput::make('title_indonesian')->label('Judul Indonesia')->required()->maxLength(200),
            Textarea::make('content_indonesian')->label('Konten Indonesia')->required()->rows(4),
            TextInput::make('title_english')->label('English title')->required()->maxLength(200),
            Textarea::make('content_english')->label('English content')->required()->rows(4),
            FileUpload::make('attachment_path')
                ->label('Lampiran')
                ->disk('s3')
                ->visibility('private')
                ->maxSize(DocumentStorage::MAX_SIZE_KB)
                ->acceptedFileTypes(DocumentStorage::acceptedMimeTypes())
                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => DocumentStorage::store($file, 'announcements/attachments'))
                ->dehydrateStateUsing(fn (mixed $state): mixed => DocumentStorage::guardPath($state, 'announcements/attachments')),
            DateTimePicker::make('expires_at')->label('Berakhir')->nullable(),
        ];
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
