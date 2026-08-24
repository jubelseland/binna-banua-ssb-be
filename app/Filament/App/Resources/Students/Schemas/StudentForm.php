<?php

namespace App\Filament\App\Resources\Students\Schemas;

use App\Enums\UserRole;
use App\Models\Student;
use App\Support\StudentPhotoStorage;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(150),
                Select::make('batch_id')
                    ->label('Kelompok')
                    ->relationship('batch', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('birthdate')
                    ->label('Tanggal lahir')
                    ->required(),
                Select::make('gender')
                    ->label('Jenis kelamin')
                    ->options([
                        'L' => 'Laki-laki',
                        'P' => 'Perempuan',
                    ])
                    ->required(),
                Textarea::make('address')
                    ->label('Alamat')
                    ->rows(3)
                    ->columnSpanFull(),

                FileUpload::make('photo_url')
                    ->label('Foto siswa')
                    ->image()
                    ->previewable(false)
                    ->disk('s3')
                    ->visibility('public')
                    ->maxSize(5120)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/gif', 'image/webp'])
                    ->helperText('Kosongkan jika tidak ingin mengubah foto. Foto akan dikompres ke WebP otomatis.')
                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file, ?Student $record): string {
                        $newPhotoPath = StudentPhotoStorage::store($file);

                        return $newPhotoPath;
                    })
                    ->columnSpanFull(),

                DatePicker::make('join_date')
                    ->label('Tanggal bergabung')
                    ->required(),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Aktif',
                        'inactive' => 'Tidak aktif',
                        'alumni' => 'Alumni',
                    ])
                    ->default('active')
                    ->required(),
                Select::make('user_id')
                    ->label('Akun siswa')
                    ->relationship(
                        'user',
                        'name',
                        fn (Builder $query, ?Student $record): Builder => $query
                            ->where('tenant_id', auth()->user()?->tenant_id)
                            ->where('role', UserRole::Siswa->value)
                            ->where(function (Builder $query) use ($record): void {
                                $query->whereDoesntHave('student');

                                if ($record?->user_id !== null) {
                                    $query->orWhereHas('student', fn (Builder $studentQuery): Builder => $studentQuery
                                        ->whereKey($record->getKey()));
                                }
                            }),
                    )
                    ->searchable()
                    ->preload()
                    ->nullable(),
            ]);
    }
}
