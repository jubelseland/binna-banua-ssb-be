<?php

namespace App\Filament\App\Resources\Students\RelationManagers;

use App\Exceptions\ApiException;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Services\StudentDocumentService;
use App\Support\DocumentStorage;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class StudentDocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Dokumen';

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
                TextColumn::make('document_type')
                    ->label('Jenis dokumen')
                    ->state(fn (StudentDocument $record): ?string => StudentDocument::documentTypeLabel($record->document_type, $record->student?->nationality))
                    ->badge(),
                TextColumn::make('original_name')
                    ->label('File')
                    ->state(fn (StudentDocument $record): ?string => filled($record->file_path) ? 'Lihat file' : null)
                    ->url(fn (StudentDocument $record): ?string => static::canManage() && filled($record->file_path)
                        ? DocumentStorage::temporaryUrl($record->file_path, $record->original_name, $record->mime_type)
                        : null)
                    ->openUrlInNewTab()
                    ->color('primary')
                    ->placeholder('-'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('student:id,tenant_id,nationality')
                ->orderByDesc('created_at')
                ->orderByDesc('id'))
            ->headerActions([
                Action::make('createDocument')
                    ->label('Upload Dokumen')
                    ->schema(fn (): array => $this->formComponents())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (array $data, Action $action, Schema $schema) use ($student): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && $student instanceof Student, 403);

                        static::executeDocumentMutation(
                            fn (): StudentDocument => app(StudentDocumentService::class)->createForAdmin($user, $student, $data),
                            $action,
                            $schema,
                        );

                        $this->refreshTableRecords(resetSearch: true);
                    }),
            ])
            ->recordActions([
                Action::make('editDocument')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit dokumen')
                    ->schema(fn (): array => $this->formComponents())
                    ->fillForm(fn (StudentDocument $record): array => $record->toArray())
                    ->visible(fn (): bool => static::canManage())
                    ->action(function (StudentDocument $record, array $data, Action $action, Schema $schema): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        static::executeDocumentMutation(
                            fn (): StudentDocument => app(StudentDocumentService::class)->updateForAdmin($user, $record, $data),
                            $action,
                            $schema,
                        );

                        $this->refreshTableRecords();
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

                        $this->refreshTableRecords();
                    }),
            ]);
    }

    /** @return array<int, Component> */
    private function formComponents(): array
    {
        $student = isset($this->ownerRecord) ? $this->getOwnerRecord() : null;
        $uploadedTypes = $student instanceof Student
            ? $student->documents()->pluck('document_type')->all()
            : [];
        $options = collect(StudentDocument::documentTypeOptions($student?->nationality))
            ->map(fn (string $label, string $type): string => in_array($type, $uploadedTypes, true)
                ? $label . ' (File sudah ter-upload)'
                : $label)
            ->all();

        return [
            Select::make('document_type')
                ->label('Jenis dokumen')
                ->options($options)
                ->disableOptionWhen(fn (string $value, Get $get): bool => in_array($value, $uploadedTypes, true) && $value !== $get('document_type'))
                ->disabled(fn (?StudentDocument $record): bool => $record instanceof StudentDocument)
                ->required()
                ->in(array_keys(StudentDocument::documentTypeOptions($student?->nationality)))
                ->validationMessages([
                    'required' => 'Jenis dokumen wajib dipilih.',
                    'in' => 'Jenis dokumen tidak valid.',
                ]),
            FileUpload::make('file_path')
                ->label('File')
                ->disk('s3')
                ->visibility('private')
                ->previewable(false)
                ->maxSize(DocumentStorage::MAX_SIZE_KB)
                ->acceptedFileTypes(DocumentStorage::acceptedMimeTypes())
                ->helperText(DocumentStorage::uploadHelperText())
                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => DocumentStorage::store($file, 'students/documents'))
                ->dehydrateStateUsing(fn (mixed $state): mixed => DocumentStorage::guardPath($state, 'students/documents'))
                ->storeFileNamesIn('original_name')
                ->required()
                ->validationMessages([
                    'required' => 'File dokumen wajib diunggah.',
                    'max' => 'Ukuran file dokumen maksimal 10 MB.',
                    'mimetypes' => 'Format file dokumen harus PDF, JPG, JPEG, PNG, WEBP, DOC, DOCX, XLS, atau XLSX.',
                ]),
        ];
    }

    private static function executeDocumentMutation(Closure $mutation, Action $action, Schema $schema): void
    {
        try {
            $mutation();
        } catch (ValidationException $exception) {
            $statePath = $schema->getStatePath();
            $mappedErrors = [];

            foreach ($exception->errors() as $key => $messages) {
                $targetKey = filled($statePath) && ! str_starts_with($key, "{$statePath}.")
                    ? "{$statePath}.{$key}"
                    : $key;
                $mappedErrors[$targetKey] = $messages;
            }

            throw ValidationException::withMessages($mappedErrors);
        } catch (ApiException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            $action->halt();
        }
    }

    private static function canManage(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('student.document.manage'));
    }

    private function refreshTableRecords(bool $resetSearch = false): void
    {
        if ($resetSearch) {
            $this->resetTableSearch();
        }

        $this->resetTable();
        $this->forceRender();
    }
}
