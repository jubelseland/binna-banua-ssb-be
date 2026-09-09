<?php

namespace App\Filament\App\Resources\Students\RelationManagers;

use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Services\StudentDocumentService;
use App\Support\DocumentStorage;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class StudentDocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $ownerRecord instanceof Student
            && $user instanceof User
            && (string) $ownerRecord->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission('student.document.manage'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->formComponents());
    }

    public function table(Table $table): Table
    {
        $student = $this->getOwnerRecord();

        return $table
            ->columns([
                TextColumn::make('document_type')->label('Jenis dokumen')->badge(),
                TextColumn::make('original_name')
                    ->label('File')
                    ->state(fn (StudentDocument $record): string => $record->original_name ?: basename($record->file_path)),
            ])
            ->headerActions([
                Action::make('createDocument')
                    ->label('Upload Dokumen')
                    ->schema($this->formComponents())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (array $data) use ($student): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && $student instanceof Student, 403);

                        app(StudentDocumentService::class)->createForAdmin($user, $student, $data);
                    }),
            ])
            ->recordActions([
                Action::make('viewDocument')
                    ->label('Lihat dokumen')
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->tooltip('Lihat dokumen')
                    ->url(fn (StudentDocument $record): ?string => DocumentStorage::temporaryUrl($record->file_path, $record->original_name, $record->mime_type))
                    ->openUrlInNewTab()
                    ->visible(fn (StudentDocument $record): bool => static::canManage() && filled($record->file_path)),
                Action::make('editDocument')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit dokumen')
                    ->schema($this->formComponents())
                    ->fillForm(fn (StudentDocument $record): array => $record->toArray())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (StudentDocument $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        app(StudentDocumentService::class)->updateForAdmin($user, $record, $data);
                    }),
                Action::make('deleteDocument')
                    ->label('Hapus')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip('Hapus dokumen')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (StudentDocument $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        app(StudentDocumentService::class)->deleteForAdmin($user, $record);
                    }),
            ]);
    }

    /** @return array<int, Component> */
    private function formComponents(): array
    {
        return [
            Select::make('document_type')
                ->label('Jenis dokumen')
                ->options([
                    'identity' => 'Identitas',
                    'family_card' => 'Kartu Keluarga',
                    'birth_certificate' => 'Akta Kelahiran',
                    'health' => 'Dokumen Kesehatan',
                    'consent' => 'Surat Persetujuan',
                ])
                ->searchable()
                ->preload()
                ->createOptionForm([
                    TextInput::make('name')
                        ->label('Jenis dokumen baru')
                        ->required()
                        ->maxLength(100),
                ])
                ->createOptionUsing(fn (array $data): string => Str::squish($data['name']))
                ->required(),
            FileUpload::make('file_path')
                ->label('File')
                ->disk('s3')
                ->visibility('private')
                ->maxSize(DocumentStorage::MAX_SIZE_KB)
                ->acceptedFileTypes(DocumentStorage::acceptedMimeTypes())
                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => DocumentStorage::store($file, 'students/documents'))
                ->dehydrateStateUsing(fn (mixed $state): mixed => DocumentStorage::guardPath($state, 'students/documents'))
                ->storeFileNamesIn('original_name')
                ->required(fn (string $operation): bool => $operation === 'create'),
        ];
    }

    private static function canManage(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('student.document.manage'));
    }
}
