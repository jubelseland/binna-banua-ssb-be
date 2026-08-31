<?php

namespace App\Filament\App\Resources\Students\RelationManagers;

use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Services\StudentDocumentService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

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
                TextColumn::make('original_name')->label('Nama file'),
                TextColumn::make('mime_type')->label('Tipe'),
                TextColumn::make('file_size')->label('Ukuran')->numeric(),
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
                Action::make('editDocument')
                    ->label('Edit')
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
            TextInput::make('document_type')->label('Jenis dokumen')->required(),
            FileUpload::make('file_path')
                ->label('File')
                ->disk('public')
                ->visibility('public')
                ->required(fn (string $operation): bool => $operation === 'create'),
            TextInput::make('original_name')->label('Nama file'),
            TextInput::make('mime_type')->label('MIME type'),
            TextInput::make('file_size')->label('Ukuran')->numeric(),
        ];
    }

    private static function canManage(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('student.document.manage'));
    }
}
